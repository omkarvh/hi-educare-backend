<?php

namespace App\Http\Controllers\School\Fees;

use App\Http\Controllers\Controller;
use App\Models\FeeDeposit;
use App\Models\OnlinePaymentRecord;
use App\Support\WhatsApp;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $schoolId = auth()->user()->school_id;

            // Fetch offline payments using SQL joins for speed and searchable student names
            $offline = DB::table('fee_deposits')
                ->join('student_fees', 'fee_deposits.student_fee_id', '=', 'student_fees.id')
                ->join('students', 'student_fees.student_id', '=', 'students.id')
                ->where('fee_deposits.school_id', $schoolId)
                ->whereNull('fee_deposits.deleted_at')
                ->select(
                    'fee_deposits.id',
                    'fee_deposits.receipt_no as order_id',
                    'fee_deposits.transaction_id',
                    'fee_deposits.student_fee_id',
                    'fee_deposits.amount',
                    DB::raw('0 as gateway_charge'),
                    'fee_deposits.amount as total_amount',
                    DB::raw("'Paid' as status"),
                    'fee_deposits.created_at',
                    'fee_deposits.payment_mode',
                    DB::raw("CONCAT_WS(' ', students.first_name, students.last_name) as student_name"),
                    DB::raw('COALESCE(students.father_phone, students.guardian_phone, students.mother_phone, students.student_phone) as wa_phone')
                );

            // Fetch online payments similarly
            $online = DB::table('online_payment_records')
                ->join('student_fees', 'online_payment_records.student_fee_id', '=', 'student_fees.id')
                ->join('students', 'student_fees.student_id', '=', 'students.id')
                ->where('online_payment_records.school_id', $schoolId)
                ->select(
                    'online_payment_records.id',
                    'online_payment_records.order_id',
                    'online_payment_records.transaction_id',
                    'online_payment_records.student_fee_id',
                    'online_payment_records.amount',
                    'online_payment_records.gateway_charge',
                    'online_payment_records.total_amount',
                    'online_payment_records.status',
                    'online_payment_records.created_at',
                    DB::raw("'Online - Gateway' as payment_mode"),
                    DB::raw("CONCAT_WS(' ', students.first_name, students.last_name) as student_name"),
                    DB::raw('COALESCE(students.father_phone, students.guardian_phone, students.mother_phone, students.student_phone) as wa_phone')
                );

            if ($request->filled('start_date') && $request->filled('end_date')) {
                $startDate = Carbon::parse($request->start_date)->startOfDay();
                $endDate = Carbon::parse($request->end_date)->endOfDay();
                $offline->whereBetween('fee_deposits.created_at', [$startDate, $endDate]);
                $online->whereBetween('online_payment_records.created_at', [$startDate, $endDate]);
            }

            // Combine into a single union query
            $unionQuery = $offline->union($online);

            // Wrap in a subquery using fromSub to handle bindings and aliases correctly for DataTables
            $query = DB::table(DB::query()->fromSub($unionQuery, 'transactions'));

            $schoolName = optional(auth()->user()->school)->name ?? config('app.name');
            $sym        = config('school.currency_symbol');

            return DataTables::of($query)
                ->addColumn('student', fn($row) => $row->student_name ?? 'N/A')
                ->addColumn('amount_formatted', fn($row) => config('school.currency_symbol') . number_format($row->amount, 2))
                ->addColumn('gateway_charge_formatted', fn($row) => config('school.currency_symbol') . number_format($row->gateway_charge, 2))
                ->addColumn('total_paid_formatted', fn($row) => '<strong>' . config('school.currency_symbol') . number_format($row->total_amount, 2) . '</strong>')
                ->editColumn('status', function ($row) {
                    $status = strtolower($row->status);
                    if ($status === 'paid' || $status === 'successful') return '<span class="badge badge-success">Success</span>';
                    if ($status === 'pending') return '<span class="badge badge-warning">Pending</span>';
                    return '<span class="badge badge-danger">Failed</span>';
                })
                ->editColumn('created_at', fn($row) => Carbon::parse($row->created_at)->format('d M, Y h:i A'))
                ->addColumn('actions', function ($row) use ($schoolName, $sym) {
                    $isPaid = in_array(strtolower($row->status), ['paid', 'successful'], true);
                    $amount = $sym . number_format($row->amount, 2);
                    $date   = Carbon::parse($row->created_at)->format('d M, Y');

                    $message = $isPaid
                        ? "Hi, thank you for your fee payment of {$amount} (Receipt #{$row->order_id}) on {$date} at {$schoolName}."
                        : "Hi, your fee payment of {$amount} at {$schoolName} is showing as \"{$row->status}\" (Ref #{$row->order_id}, {$date}). Please let us know if you need help completing it.";

                    $html = $isPaid
                        ? '<a href="' . route('school.fees.receipt', $row->id) . '" class="btn btn-xs btn-info" target="_blank"><i class="fas fa-print"></i> Receipt</a>'
                        : '';

                    $html .= ' ' . WhatsApp::button($row->wa_phone ?? null, $message);

                    return $html;
                })
                ->rawColumns(['total_paid_formatted', 'status', 'actions'])
                ->make(true);
        }

        return view('school.fees.transactions.index');
    }
}
