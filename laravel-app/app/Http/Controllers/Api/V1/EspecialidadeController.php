<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEspecialidadeRequest;
use App\Http\Requests\UpdateEspecialidadeRequest;
use App\Http\Resources\EspecialidadeResource;
use App\Models\Especialidade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class EspecialidadeController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return EspecialidadeResource::collection(
            Especialidade::orderBy('nome')->paginate(15)
        );
    }

    public function store(StoreEspecialidadeRequest $request): JsonResponse
    {
        $especialidade = Especialidade::create($request->validated());

        return EspecialidadeResource::make($especialidade)
            ->response()
            ->setStatusCode(201);
    }

    public function show(Especialidade $especialidade): EspecialidadeResource
    {
        return new EspecialidadeResource($especialidade);
    }

    public function update(UpdateEspecialidadeRequest $request, Especialidade $especialidade): EspecialidadeResource
    {
        $especialidade->update($request->validated());

        return new EspecialidadeResource($especialidade);
    }

    public function destroy(Especialidade $especialidade): JsonResponse|Response
    {
        if ($especialidade->medicos()->exists()) {
            return response()->json([
                'message' => 'Não é possível excluir uma especialidade com médicos vinculados.',
            ], 409);
        }

        $especialidade->delete();

        return response()->noContent();
    }
}