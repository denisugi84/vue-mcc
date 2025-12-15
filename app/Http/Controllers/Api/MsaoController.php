<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Msao;
use Barryvdh\DomPDF\Facade\Pdf;

class MsaoController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Msao::with(['aircraft.customer', 'category', 'status', 'creator']);

        // Search query - must be grouped to avoid interfering with other filters
        $searchQuery = $request->query('q');
        if (!empty($searchQuery)) {
            $query->where(function($q) use ($searchQuery) {
                $q->where('msao_number', 'like', "%$searchQuery%")
                  ->orWhere('description', 'like', "%$searchQuery%");
            });
        }

        $category = $request->query('category');
        if (!empty($category)) {
            $categories = explode(',', $category);
            $query->whereHas('category', function($q) use ($categories) {
                $q->whereIn('code', $categories);
            });
        }

        $status = $request->query('status');
        if (!empty($status)) {
            $query->whereHas('status', function($q) use ($status) {
                $q->where('description', $status);
            });
        }

        $acType = $request->query('acType');
        if (!empty($acType)) {
            $acTypes = explode(',', $acType);
            $query->whereHas('aircraft', function($q) use ($acTypes) {
                $q->whereIn('type', $acTypes);
            });
        }

        $acReg = $request->query('acReg');
        if (!empty($acReg)) {
            $query->whereHas('aircraft', function($q) use ($acReg) {
                $q->where('registration', 'like', '%' . $acReg . '%');
            });
        }

        $customer = $request->query('customer');
        if (!empty($customer)) {
            $query->whereHas('aircraft.customer', function($q) use ($customer) {
                $q->where('name', $customer);
            });
        }

        $subject = $request->query('subject');
        if (!empty($subject)) {
            $query->where('description', 'like', '%' . $subject . '%');
        }

        if ($request->query('hideClosed') === 'true') {
            $query->whereHas('status', function($q) {
                $q->whereNotIn('description', ['Closed', 'Cancel']);
            });
        }

        $dateFrom = $request->query('dateFrom');
        if (!empty($dateFrom)) {
            $query->where('create_date', '>=', $dateFrom);
        }

        $dateTo = $request->query('dateTo');
        if (!empty($dateTo)) {
            $query->where('create_date', '<=', $dateTo);
        }

        $page = $request->query('page', 1);
        $itemsPerPage = $request->query('itemsPerPage', 10);
        
        if ($request->has('sortBy') && $request->has('orderBy')) {
            $sortBy = $request->query('sortBy');
            $orderBy = $request->query('orderBy');
            
            // Handle relationship sorting
            switch ($sortBy) {
                case 'ac_type':
                    $query->join('aircrafts', 'msaos.aircraft_id', '=', 'aircrafts.id')
                          ->orderBy('aircrafts.type', $orderBy)
                          ->select('msaos.*');
                    break;
                case 'ac_reg':
                    $query->join('aircrafts as aircraft_reg', 'msaos.aircraft_id', '=', 'aircraft_reg.id')
                          ->orderBy('aircraft_reg.registration', $orderBy)
                          ->select('msaos.*');
                    break;
                case 'customer':
                    $query->join('customers', 'msaos.customer_id', '=', 'customers.id')
                          ->orderBy('customers.name', $orderBy)
                          ->select('msaos.*');
                    break;
                case 'category':
                    $query->join('category_msao', 'msaos.category_id', '=', 'category_msao.id')
                          ->orderBy('category_msao.code', $orderBy)
                          ->select('msaos.*');
                    break;
                case 'status':
                    $query->join('status_msao', 'msaos.status_id', '=', 'status_msao.id')
                          ->orderBy('status_msao.description', $orderBy)
                          ->select('msaos.*');
                    break;
                case 'creator':
                    $query->join('users as creator_user', 'msaos.create_id', '=', 'creator_user.id')
                          ->orderBy('creator_user.full_name', $orderBy)
                          ->select('msaos.*');
                    break;
                case 'subject':
                    $query->orderBy('description', $orderBy);
                    break;
                case 'dfp_path':
                    $query->orderBy('dfp_path', $orderBy);
                    break;
                default:
                    $query->orderBy($sortBy, $orderBy);
                    break;
            }
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $total = $query->count();
        $msaos = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        // Calculate statistics
        $totalMsaos = Msao::count();
        $openCount = Msao::whereHas('status', function($q) {
            $q->where('description', 'Open');
        })->count();
        $progressCount = Msao::whereHas('status', function($q) {
            $q->where('description', 'Progress');
        })->count();
        $waitingDfpCount = Msao::whereHas('status', function($q) {
            $q->where('description', 'Waiting DFP');
        })->count();
        $closedCount = Msao::whereHas('status', function($q) {
            $q->where('description', 'Closed');
        })->count();
        $cancelCount = Msao::whereHas('status', function($q) {
            $q->where('description', 'Cancel');
        })->count();

        return response()->json([
            'msaos' => $msaos->items(),
            'total' => $total,
            'stats' => [
                'totalMsaos' => $totalMsaos,
                'openCount' => $openCount,
                'progressCount' => $progressCount,
                'waitingDfpCount' => $waitingDfpCount,
                'closedCount' => $closedCount,
                'cancelCount' => $cancelCount,
            ],
        ], 200);
    }

    public function show($id): JsonResponse
    {
        $msao = Msao::with(['aircraft.customer', 'category', 'status', 'creator'])->findOrFail($id);
        return response()->json(['data' => $msao], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'msao_number' => 'required|string|unique:msaos|regex:/^8\d{8}$/',
            'aircraft_id' => 'required|exists:aircrafts,id',
            'category_id' => 'required|exists:category_msao,id',
            'status_id' => 'required|exists:status_msao,id',
            'create_date' => 'required|date',
            'close_date' => 'nullable|date',
            'created_by' => 'required|string',
            'user_id' => 'nullable|exists:users,id',
            'description' => 'required|string',
            'remarks' => 'nullable|string',
            'pdf' => 'required|file|mimes:pdf|max:10240',
            'dfp' => 'nullable|file|mimes:pdf|max:10240',
        ], [
            'msao_number.regex' => 'The MSAO number must be 9 digits starting with 8 (format: 8XXXXXXXX).',
        ]);

        // Handle created_by username conversion to create_id
        if (isset($validated['created_by'])) {
            $user = \App\Models\User::where('username', $validated['created_by'])->first();
            if ($user) {
                $validated['create_id'] = $user->id;
            }
            unset($validated['created_by']);
        }

        // Handle PDF file upload
        if ($request->hasFile('pdf')) {
            $pdfFile = $request->file('pdf');
            $pdfFileName = $validated['msao_number'] . '.pdf';
            $pdfPath = $pdfFile->storeAs('msao', $pdfFileName, 'public');
            $validated['pdf_path'] = '/storage/' . $pdfPath;
        }

        // Handle DFP file upload
        if ($request->hasFile('dfp')) {
            $dfpFile = $request->file('dfp');
            $dfpFileName = $validated['msao_number'] . '-DFP.pdf';
            $dfpPath = $dfpFile->storeAs('msao', $dfpFileName, 'public');
            $validated['dfp_path'] = '/storage/' . $dfpPath;
        }

        // Remove file fields before creating record
        unset($validated['pdf']);
        unset($validated['dfp']);

        $msao = Msao::create($validated);
        $msao->load(['aircraft.customer', 'category', 'status', 'creator']);

        return response()->json(['data' => $msao], 201);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $msao = Msao::findOrFail($id);

        $validated = $request->validate([
            'msao_number' => 'sometimes|string|unique:msaos,msao_number,' . $id,
            'aircraft_id' => 'sometimes|exists:aircrafts,id',
            'category_id' => 'sometimes|exists:category_msao,id',
            'status_id' => 'sometimes|exists:status_msao,id',
            'create_date' => 'nullable|date',
            'close_date' => 'nullable|date',
            'created_by' => 'nullable|string',
            'user_id' => 'nullable|exists:users,id',
            'description' => 'nullable|string',
            'remarks' => 'nullable|string',
            'pdf' => 'nullable|file|mimes:pdf|max:10240',
            'dfp' => 'nullable|file|mimes:pdf|max:10240',
        ]);

        // Handle created_by username conversion to create_id
        if (isset($validated['created_by'])) {
            $user = \App\Models\User::where('username', $validated['created_by'])->first();
            if ($user) {
                $validated['create_id'] = $user->id;
            }
            unset($validated['created_by']);
        }

        // Handle PDF file upload
        if ($request->hasFile('pdf')) {
            $pdfFile = $request->file('pdf');
            $pdfFileName = $msao->msao_number . '.pdf';
            $pdfPath = $pdfFile->storeAs('msao', $pdfFileName, 'public');
            $validated['pdf_path'] = '/storage/' . $pdfPath;
        }

        // Handle DFP file upload
        if ($request->hasFile('dfp')) {
            $dfpFile = $request->file('dfp');
            $dfpFileName = $msao->msao_number . '-DFP.pdf';
            $dfpPath = $dfpFile->storeAs('msao', $dfpFileName, 'public');
            $validated['dfp_path'] = '/storage/' . $dfpPath;
        }

        // Remove file fields before updating record
        unset($validated['pdf']);
        unset($validated['dfp']);

        $msao->update($validated);
        $msao->load(['aircraft.customer', 'category', 'status', 'creator']);

        return response()->json(['data' => $msao], 200);
    }

    public function destroy($id): JsonResponse
    {
        $msao = Msao::findOrFail($id);
        $msao->delete();

        return response()->json(['message' => 'MSAO deleted successfully'], 200);
    }

    public function exportPdf(Request $request)
    {
        // Debug: Log all request parameters
        \Log::info('Export PDF Request:', $request->all());
        
        // Get MSAOs with relationships
        $query = Msao::with(['aircraft.customer', 'category', 'status', 'creator']);

        // Debug: Log SQL before filters
        \Log::info('SQL before filters:', ['sql' => $query->toSql()]);

        // Apply filters
        $category = $request->query('category');
        if (!empty($category)) {
            \Log::info('Filtering by category:', ['category' => $category]);
            $categories = explode(',', $category);
            $query->whereHas('category', function($q) use ($categories) {
                $q->whereIn('code', $categories);
            });
        }

        $status = $request->query('status');
        if (!empty($status)) {
            \Log::info('Filtering by status:', ['status' => $status]);
            $query->whereHas('status', function($q) use ($status) {
                $q->where('description', $status);
            });
        }

        $acType = $request->query('acType');
        if (!empty($acType)) {
            \Log::info('Filtering by acType:', ['acType' => $acType]);
            $acTypes = explode(',', $acType);
            $query->whereHas('aircraft', function($q) use ($acTypes) {
                $q->whereIn('type', $acTypes);
            });
        }

        $acReg = $request->query('acReg');
        if (!empty($acReg)) {
            \Log::info('Filtering by acReg:', ['acReg' => $acReg]);
            $query->whereHas('aircraft', function($q) use ($acReg) {
                $q->where('registration', 'like', '%' . $acReg . '%');
            });
        }

        $customer = $request->query('customer');
        if (!empty($customer)) {
            \Log::info('Filtering by customer:', ['customer' => $customer]);
            $query->whereHas('aircraft.customer', function($q) use ($customer) {
                $q->where('name', $customer);
            });
        }

        $subject = $request->query('subject');
        if (!empty($subject)) {
            \Log::info('Filtering by subject:', ['subject' => $subject]);
            $query->where('description', 'like', '%' . $subject . '%');
        }

        if ($request->query('hideClosed') === 'true') {
            \Log::info('Hiding closed and cancel MSAOs');
            $query->whereHas('status', function($q) {
                $q->whereNotIn('description', ['Closed', 'Cancel']);
            });
        }

        $dateFrom = $request->query('dateFrom');
        if (!empty($dateFrom)) {
            \Log::info('Filtering by dateFrom:', ['dateFrom' => $dateFrom]);
            $query->where('create_date', '>=', $dateFrom);
        }

        $dateTo = $request->query('dateTo');
        if (!empty($dateTo)) {
            \Log::info('Filtering by dateTo:', ['dateTo' => $dateTo]);
            $query->where('create_date', '<=', $dateTo);
        }

        // Search by MSAO number
        $searchQuery = $request->query('q');
        if (!empty($searchQuery)) {
            \Log::info('Filtering by search query:', ['q' => $searchQuery]);
            $query->where('msao_number', 'like', '%' . $searchQuery . '%');
        }

        // Apply sorting if provided
        $sortBy = $request->query('sortBy');
        $orderBy = $request->query('orderBy', 'asc');

        if ($sortBy) {
            \Log::info('Sorting:', ['sortBy' => $sortBy, 'orderBy' => $orderBy]);
            switch ($sortBy) {
                case 'ac_type':
                    $query->join('aircrafts', 'msaos.aircraft_id', '=', 'aircrafts.id')
                          ->orderBy('aircrafts.type', $orderBy)
                          ->select('msaos.*');
                    break;
                case 'ac_reg':
                    $query->join('aircrafts as aircraft_reg', 'msaos.aircraft_id', '=', 'aircraft_reg.id')
                          ->orderBy('aircraft_reg.registration', $orderBy)
                          ->select('msaos.*');
                    break;
                case 'customer':
                    $query->join('customers', 'msaos.customer_id', '=', 'customers.id')
                          ->orderBy('customers.name', $orderBy)
                          ->select('msaos.*');
                    break;
                case 'category':
                    $query->join('category_msao', 'msaos.category_id', '=', 'category_msao.id')
                          ->orderBy('category_msao.code', $orderBy)
                          ->select('msaos.*');
                    break;
                case 'status':
                    $query->join('status_msao', 'msaos.status_id', '=', 'status_msao.id')
                          ->orderBy('status_msao.description', $orderBy)
                          ->select('msaos.*');
                    break;
                case 'subject':
                    $query->orderBy('description', $orderBy);
                    break;
                case 'dfp_path':
                    $query->orderBy('dfp_path', $orderBy);
                    break;
                case 'msao_number':
                    $query->orderBy('msao_number', $orderBy);
                    break;
                case 'create_date':
                    $query->orderBy('create_date', $orderBy);
                    break;
                default:
                    $query->orderBy('created_at', 'desc');
                    break;
            }
        } else {
            $query->orderBy('created_at', 'desc');
        }

        // Debug: Log final SQL
        \Log::info('Final SQL:', ['sql' => $query->toSql(), 'bindings' => $query->getBindings()]);

        $msaos = $query->get();
        
        // If we used JOINs for sorting, we need to reload the relationships
        if ($sortBy && in_array($sortBy, ['ac_type', 'ac_reg', 'customer', 'category', 'status'])) {
            $msaos->load(['aircraft.customer', 'category', 'status']);
        }
        
        // Debug: Log count and first item with relations
        \Log::info('MSAOs found for export:', [
            'count' => $msaos->count(),
            'first_msao' => $msaos->first() ? [
                'msao_number' => $msaos->first()->msao_number,
                'has_aircraft' => $msaos->first()->aircraft ? true : false,
                'has_customer' => $msaos->first()->customer ? true : false,
                'has_category' => $msaos->first()->category ? true : false,
                'has_status' => $msaos->first()->status ? true : false,
            ] : 'No MSAOs found'
        ]);

        // Get primary color from request or use default
        $primaryColor = $request->query('primaryColor', '#1565c0');

        $pdf = Pdf::loadView('pdf.msao-report', [
            'msaos' => $msaos,
            'generatedAt' => now()->format('d M Y H:i'),
            'primaryColor' => $primaryColor,
        ]);

        return $pdf->download('MSAO_Report_' . now()->format('Y-m-d') . '.pdf');
    }
}
