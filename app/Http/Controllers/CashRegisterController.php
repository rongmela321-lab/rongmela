<?php

namespace App\Http\Controllers;

use Auth;
use App\Models\Account;
use App\Models\Sale;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Returns;
use App\Models\CashRegister;
use App\Models\MoneyTransfer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CashRegisterController extends Controller
{
	public function index()
	{
		if(Auth::user()->role_id <= 2) {
			$lims_cash_register_all = CashRegister::with('user', 'warehouse')->get();
			return view('backend.cash_register.index', compact('lims_cash_register_all'));
		}
		else
			return redirect()->back()->with('not_permitted', __('db.Sorry! You are not allowed to access this module'));
	}
	public function store(Request $request)
	{
		$data = $request->all();
		$data['status'] = true;
		$data['user_id'] = Auth::id();
		CashRegister::create($data);
		return redirect()->back()->with('message', __('db.Cash register created successfully'));
	}

	private function ensureMoneyTransferCashRegisterColumn(): void
	{
		if (!Schema::hasColumn('money_transfers', 'cash_register_id')) {
			Schema::table('money_transfers', function ($table) {
				$table->integer('cash_register_id')->nullable()->after('amount');
			});
		}
	}

	/**
	 * Auto-link unassigned expenses, supplier payments, and transfers into Cash in Hand
	 * created during the active cash register session.
	 */
	private function linkUnassignedTransactions(CashRegister $cash_register_data, ?int $defaultAccountId): void
	{
		Expense::where(function($q) {
			$q->whereNull('cash_register_id')->orWhere('cash_register_id', 0);
		})
		->where(function($q) use ($cash_register_data) {
			$q->where('warehouse_id', $cash_register_data->warehouse_id)
			  ->orWhere('user_id', $cash_register_data->user_id);
		})
		->whereDate('created_at', '>=', date('Y-m-d', strtotime($cash_register_data->created_at)))
		->update(['cash_register_id' => $cash_register_data->id]);

		Payment::where(function($q) {
			$q->whereNull('cash_register_id')->orWhere('cash_register_id', 0);
		})
		->whereNotNull('purchase_id')
		->where(function($q) use ($cash_register_data) {
			$q->where('user_id', $cash_register_data->user_id)
			  ->orWhereExists(function ($subQuery) use ($cash_register_data) {
				  $subQuery->select(DB::raw(1))
						   ->from('purchases')
						   ->whereColumn('purchases.id', 'payments.purchase_id')
						   ->where('purchases.warehouse_id', $cash_register_data->warehouse_id);
			  });
		})
		->whereDate('created_at', '>=', date('Y-m-d', strtotime($cash_register_data->created_at)))
		->update(['cash_register_id' => $cash_register_data->id]);

		if ($defaultAccountId) {
			MoneyTransfer::where(function($q) {
				$q->whereNull('cash_register_id')->orWhere('cash_register_id', 0);
			})
			->where(function($q) use ($defaultAccountId) {
				$q->where(function($sub) use ($defaultAccountId) {
					$sub->where('to_account_id', $defaultAccountId)
						->where('from_account_id', '!=', $defaultAccountId);
				})->orWhere(function($sub) use ($defaultAccountId) {
					$sub->where('from_account_id', $defaultAccountId)
						->where('to_account_id', '!=', $defaultAccountId);
				});
			})
			->where('created_at', '>=', $cash_register_data->created_at)
			->update(['cash_register_id' => $cash_register_data->id]);
		}
	}

	private function getDefaultCashAccountId(): ?int
	{
		$defaultAccountId = Account::where('is_default', true)->value('id');
		if (!$defaultAccountId) {
			$defaultAccountId = Account::whereRaw('LOWER(name) = ?', ['cash in hand'])->value('id');
		}
		return $defaultAccountId ? (int) $defaultAccountId : null;
	}

	public function getDetails($id)
	{
		$this->ensureMoneyTransferCashRegisterColumn();
		$cash_register_data = CashRegister::find($id);
		$defaultAccountId = $this->getDefaultCashAccountId();

		if ($cash_register_data && $cash_register_data->status) {
			$this->linkUnassignedTransactions($cash_register_data, $defaultAccountId);
		}

		$data['cash_in_hand'] = $cash_register_data->cash_in_hand;
		$data['total_sale_amount'] = Sale::where([
										['cash_register_id', $cash_register_data->id],
										['sale_status', 1]
									])->whereNull('deleted_at')->sum(DB::raw('grand_total / exchange_rate'));
		$data['total_payment'] = Payment::where('cash_register_id', $cash_register_data->id)
								->whereNotNull('sale_id')
								->sum(DB::raw('amount / exchange_rate'));
		$data['cash_payment'] = Payment::where([
									['cash_register_id', $cash_register_data->id],
									['paying_method', 'Cash']
								])
								->whereNotNull('sale_id')
								->sum(DB::raw('amount / exchange_rate'));
		$data['credit_card_payment'] = Payment::where([
									['cash_register_id', $cash_register_data->id],
									['paying_method', 'Credit Card']
								])
								->whereNotNull('sale_id')
								->sum(DB::raw('amount / exchange_rate'));
		$data['gift_card_payment'] = Payment::where([
									['cash_register_id', $cash_register_data->id],
									['paying_method', 'Gift Card']
								])
								->whereNotNull('sale_id')
								->sum(DB::raw('amount / exchange_rate'));
		$data['deposit_payment'] = Payment::where([
									['cash_register_id', $cash_register_data->id],
									['paying_method', 'Deposit']
								])
								->whereNotNull('sale_id')
								->sum(DB::raw('amount / exchange_rate'));
		$data['cheque_payment'] = Payment::where([
									['cash_register_id', $cash_register_data->id],
									['paying_method', 'Cheque']
								])
								->whereNotNull('sale_id')
								->sum(DB::raw('amount / exchange_rate'));
		$data['paypal_payment'] = Payment::where([
									['cash_register_id', $cash_register_data->id],
									['paying_method', 'Paypal']
								])
								->whereNotNull('sale_id')
								->sum(DB::raw('amount / exchange_rate'));
		$data['total_supplier_payment'] = Payment::where('cash_register_id', $cash_register_data->id)
										->whereNotNull('purchase_id')
										->sum(DB::raw('amount / exchange_rate'));
		$data['total_sale_return'] = Returns::where('cash_register_id', $cash_register_data->id)->sum(DB::raw('grand_total / exchange_rate'));
		$data['total_expense'] = Expense::where('cash_register_id', $cash_register_data->id)->sum('amount');
		$data['card_to_cash_transfer'] = $defaultAccountId
			? MoneyTransfer::where('cash_register_id', $cash_register_data->id)
				->where('to_account_id', $defaultAccountId)
				->where('from_account_id', '!=', $defaultAccountId)
				->sum('amount')
			: 0;
		$data['cash_to_bank_transfer'] = $defaultAccountId
			? MoneyTransfer::where('cash_register_id', $cash_register_data->id)
				->where('from_account_id', $defaultAccountId)
				->where('to_account_id', '!=', $defaultAccountId)
				->sum('amount')
			: 0;
		$deductions = $data['total_sale_return'] + $data['total_expense'] + $data['total_supplier_payment'];
		$data['daily_cash'] = $data['cash_payment'] - $deductions;
		$data['total_cash'] = $data['cash_in_hand'] + $data['cash_payment'] + $data['card_to_cash_transfer'] - $data['cash_to_bank_transfer'] - $deductions;
		$data['total_balance'] = $data['cash_in_hand'] + $data['total_payment'] - $deductions;
		$data['status'] = $cash_register_data->status;
		return $data;
	}

	public function close(Request $request)
	{
		$this->ensureMoneyTransferCashRegisterColumn();
		$cash_register_data = CashRegister::find($request->cash_register_id);
		if ($cash_register_data) {
			$this->linkUnassignedTransactions($cash_register_data, $this->getDefaultCashAccountId());

			$cash_register_data->closing_balance = $request->closing_balance;
			$cash_register_data->actual_cash = $request->actual_cash;
			$cash_register_data->status = 0;
			$cash_register_data->save();
		}
		return redirect()->back()->with('message', __('db.Cash register closed successfully'));
	}

    public function checkAvailability($warehouse_id)
    {
    	$open_register_number = CashRegister::select('id')->where([
						    		['user_id', Auth::id()],
						    		['warehouse_id', $warehouse_id],
						    		['status', true]
						    	])->first();
    	if($open_register_number)
    		return $open_register_number->id;
    	else
    		return 'false';
    }
}
