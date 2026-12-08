<?php

use App\Data\ClienteFiltrosData;
use App\Enums\ClienteStatus;
use App\Enums\SortDirection;
use App\Models\Cliente;
use App\Models\User;
use App\Repositories\Contracts\ClienteRepositoryInterface;
use App\Repositories\Eloquent\ClienteRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

beforeEach(function () {
    $this->repository = app(ClienteRepositoryInterface::class);
    $this->user = User::factory()->create();
});

it('resolve a implementação Eloquent pelo container', function () {
    expect($this->repository)->toBeInstanceOf(ClienteRepository::class);
});

describe('paginateByUser', function () {
    it('retorna somente clientes do usuário', function () {
        Cliente::factory()->count(2)->for($this->user)->create();
        Cliente::factory()->count(2)->create();

        expect($this->repository->paginateByUser($this->user, new ClienteFiltrosData, 15)->total())->toBe(2);
    });

    it('busca por nome, e-mail, documento e telefone', function (string $busca) {
        Cliente::factory()->for($this->user)->create([
            'nome' => 'Carla Mendes',
            'email' => 'carla@exemplo.com.br',
            'cpf_cnpj' => '52998224725',
            'telefone' => '21987654321',
        ]);
        Cliente::factory()->for($this->user)->create(['nome' => 'Outro', 'email' => 'outro@x.com', 'telefone' => '11911112222']);

        $resultado = $this->repository->paginateByUser($this->user, new ClienteFiltrosData(busca: $busca), 15);

        expect($resultado->total())->toBe(1)
            ->and($resultado->items()[0]->nome)->toBe('Carla Mendes');
    })->with(['mendes', 'carla@', '529.982', '98765-4321']);

    it('filtra por status', function () {
        Cliente::factory()->count(2)->for($this->user)->ativo()->create();
        Cliente::factory()->for($this->user)->inativo()->create();

        $resultado = $this->repository->paginateByUser($this->user, new ClienteFiltrosData(status: ClienteStatus::Inativo), 15);

        expect($resultado->total())->toBe(1);
    });

    it('ordena pelo campo e direção informados', function () {
        Cliente::factory()->for($this->user)->create(['nome' => 'Bruno']);
        Cliente::factory()->for($this->user)->create(['nome' => 'Ana']);
        Cliente::factory()->for($this->user)->create(['nome' => 'Carlos']);

        $asc = $this->repository->paginateByUser($this->user, new ClienteFiltrosData, 15);
        $desc = $this->repository->paginateByUser($this->user, new ClienteFiltrosData(direcao: SortDirection::Desc), 15);

        expect(collect($asc->items())->pluck('nome')->all())->toBe(['Ana', 'Bruno', 'Carlos'])
            ->and(collect($desc->items())->pluck('nome')->all())->toBe(['Carlos', 'Bruno', 'Ana']);
    });

    it('pagina com o tamanho informado', function () {
        Cliente::factory()->count(3)->for($this->user)->create();

        $resultado = $this->repository->paginateByUser($this->user, new ClienteFiltrosData, 2);

        expect($resultado->count())->toBe(2)
            ->and($resultado->lastPage())->toBe(2);
    });
});
