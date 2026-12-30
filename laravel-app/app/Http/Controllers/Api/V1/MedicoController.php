<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMedicoRequest;
use App\Http\Requests\UpdateMedicoRequest;
use App\Http\Resources\MedicoResource;
use App\Models\Medico;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class MedicoController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $medicos = Medico::query()
            ->with(['user', 'especialidade'])
            ->when($request->query('busca'), fn ($q, $busca) => $q->whereHas(
                'user', fn ($u) => $u->where('name', 'like', "%{$busca}%")
            ))
            ->when($request->query('especialidade_id'), fn ($q, $id) => $q->where('especialidade_id', $id))
            ->orderBy(User::select('name')->whereColumn('users.id', 'medicos.user_id'))
            ->paginate(15);

        return MedicoResource::collection($medicos);
    }

    public function store(StoreMedicoRequest $request): JsonResponse
    {
        $dados = $request->validated();

        $medico = DB::transaction(function () use ($dados) {
            $user = new User(Arr::only($dados, ['name', 'email', 'password']));
            $user->role = 'medico'; // role não é preenchível em massa, de propósito
            $user->save();

            return Medico::create([
                'user_id'          => $user->id,
                'especialidade_id' => $dados['especialidade_id'],
                'crm'              => $dados['crm'],
            ]);
        });

        return MedicoResource::make($medico->load(['user', 'especialidade']))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Medico $medico): MedicoResource
    {
        return new MedicoResource($medico->load(['user', 'especialidade']));
    }

    public function update(UpdateMedicoRequest $request, Medico $medico): MedicoResource
    {
        $dados = $request->validated();

        DB::transaction(function () use ($dados, $medico) {
            $medico->user->update(Arr::only($dados, ['name', 'email', 'password']));
            $medico->update(Arr::only($dados, ['especialidade_id', 'crm']));
        });

        return new MedicoResource($medico->load(['user', 'especialidade']));
    }

    public function destroy(Request $request, Medico $medico): JsonResponse|Response
    {
        abort_unless($request->user()->role === 'admin', 403);

        if ($medico->consultas()->exists()
            || $medico->prontuarios()->exists()
            || $medico->user->relatoriosPdf()->exists()) {
            return response()->json([
                'message' => 'Não é possível excluir um médico com consultas, prontuários ou relatórios.',
            ], 409);
        }

        DB::transaction(function () use ($medico) {
            $user = $medico->user;
            $medico->delete();
            $user->delete();
        });

        return response()->noContent();
    }
}