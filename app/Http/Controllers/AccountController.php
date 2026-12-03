<?php

namespace App\Http\Controllers;

use App\DataTransferObjects\AccountData;
use App\Http\Requests\StoreAccountRequest;
use App\Http\Requests\TransferAccountRequest;
use App\Http\Requests\UpdateAccountRequest;
use App\Models\Account;
use App\Repositories\AccountRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class AccountController extends Controller
{
    public function __construct(private readonly AccountRepository $accountRepository) {}

    public function index(Request $request): JsonResponse
    {
        $accounts = $this->accountRepository->get($request->user()->id);

        return response()->json($accounts, 200);
    }

    public function store(StoreAccountRequest $request): JsonResponse
    {
        $account = $this->accountRepository->store(AccountData::fromValidated($request->validated()));

        return response()->json($account, 201);
    }

    public function update(UpdateAccountRequest $request, Account $account): JsonResponse
    {
        Gate::authorize('update', $account);

        $account = $this->accountRepository->update($account, AccountData::fromValidated($request->validated()));

        return response()->json($account);
    }

    public function transfer(TransferAccountRequest $request): JsonResponse
    {
        $accountFrom = Account::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($request->integer('account_from'));
        $accountTo = Account::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($request->integer('account_to'));

        $this->accountRepository->transfer($accountFrom, $accountTo, $request->float('amount'));

        return response()->json([], 200);
    }

    public function destroy(Account $account): Response
    {
        Gate::authorize('delete', $account);

        $this->accountRepository->delete($account);

        return response()->noContent();
    }

    public function restore(Request $request, int $id): JsonResponse
    {
        $account = Account::query()
            ->withTrashed()
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        Gate::authorize('restore', $account);

        $account = $this->accountRepository->restore($account);

        return response()->json($account);
    }
}
