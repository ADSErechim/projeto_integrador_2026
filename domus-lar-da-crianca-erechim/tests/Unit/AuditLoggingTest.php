<?php

namespace Tests\Unit;

use App\Http\Middleware\RegistrarAuditoriaRequisicao;
use App\Models\Acolhido;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditRecorder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class AuditLoggingTest extends TestCase
{
    public function test_request_is_recorded_with_route_and_correlation_metadata(): void
    {
        $request = $this->requestForRoute('GET', 'buscar-documento', 'af448128-9274-477f-8761-c2922623a267');
        $middleware = app(RegistrarAuditoriaRequisicao::class);

        $response = $middleware->handle($request, static fn (): Response => new Response('', 200));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'request.completed',
            'category' => 'buscar-documento',
            'http_method' => 'GET',
            'response_status' => 200,
            'request_id' => $request->attributes->get('audit_request_id'),
            'ip_address' => '203.0.113.10',
            'user_agent' => 'Audit test client',
        ]);
    }

    public function test_validation_exception_is_recorded_and_rethrown(): void
    {
        $request = $this->requestForRoute('POST', 'acolhimento.store', 'dc14c479-cce6-4451-b9e5-83a9de1d08d2');
        $middleware = app(RegistrarAuditoriaRequisicao::class);

        try {
            $middleware->handle($request, static function (): never {
                throw ValidationException::withMessages(['nome' => 'Obrigatório.']);
            });
            $this->fail('The validation exception should be rethrown.');
        } catch (ValidationException) {
            $this->assertDatabaseHas('audit_logs', [
                'event' => 'request.failed',
                'category' => 'acolhimento.store',
                'http_method' => 'POST',
                'response_status' => 422,
                'request_id' => $request->attributes->get('audit_request_id'),
                'new_values' => json_encode(['exception' => ValidationException::class]),
            ]);
        }
    }

    public function test_request_records_authenticated_actor(): void
    {
        $request = $this->requestForRoute('GET', 'acolhimento', '912ed5b6-2164-4e3b-bd7c-8525e3f7d980');
        $user = new User;
        $user->setAttribute('id', 7);
        $request->setUserResolver(static fn (): User => $user);

        app(RegistrarAuditoriaRequisicao::class)->handle(
            $request,
            static fn (): Response => new Response('', 200),
        );

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'request.completed',
            'user_id' => 7,
            'request_id' => $request->attributes->get('audit_request_id'),
        ]);
    }

    public function test_model_create_and_update_record_filtered_diffs(): void
    {
        $this->createAcolhidoTable();
        $request = $this->requestForRoute('POST', 'acolhimento.store', '3f62a5ac-d920-4d6a-a5e2-19da9f54d646');
        app('request')->attributes->set('audit_request_id', $request->attributes->get('audit_request_id'));

        $acolhido = Acolhido::query()->create([
            'nome' => 'Nome inicial',
            'cpf' => '52998224725',
            'status' => 'ATIVO',
            'endereco' => 'Endereco sensivel',
        ]);

        $acolhido->update(['nome' => 'Nome atualizado']);

        $created = AuditLog::query()->where('event', 'created')->firstOrFail();
        $updated = AuditLog::query()->where('event', 'updated')->firstOrFail();

        $this->assertSame($request->attributes->get('audit_request_id'), $created->request_id);
        $this->assertSame('Nome inicial', $created->new_values['nome']);
        $this->assertSame('52998224725', $created->new_values['cpf']);
        $this->assertSame('Endereco sensivel', $created->new_values['endereco']);
        $this->assertSame('Nome inicial', $updated->old_values['nome']);
        $this->assertSame('Nome atualizado', $updated->new_values['nome']);
        $this->assertSame($request->attributes->get('audit_request_id'), $updated->request_id);
    }

    public function test_sensitive_credentials_are_removed_recursively(): void
    {
        $filtered = app(AuditRecorder::class)->filterAuditAttributes([
            'nome' => 'Ana',
            'senha' => 'credential',
            'api_token' => 'token',
            'historicoSaude' => [
                'alergiasConhecidas' => 'Amendoim',
                'session_cookie' => 'private',
            ],
        ]);

        $this->assertSame([
            'nome' => 'Ana',
            'historicoSaude' => ['alergiasConhecidas' => 'Amendoim'],
        ], $filtered);
    }

    public function test_model_and_audit_changes_roll_back_together(): void
    {
        $this->createAcolhidoTable();

        try {
            DB::transaction(static function (): void {
                Acolhido::query()->create(['nome' => 'Registro transacional']);
                throw new RuntimeException('Rollback expected.');
            });
        } catch (RuntimeException $exception) {
            $this->assertSame('Rollback expected.', $exception->getMessage());
        }

        $this->assertDatabaseMissing('Acolhido', ['nome' => 'Registro transacional']);
        $this->assertDatabaseMissing('audit_logs', ['event' => 'created']);
    }

    public function test_external_changes_use_the_same_filtered_audit_storage(): void
    {
        app(AuditRecorder::class)->recordExternalChange(
            Acolhido::class,
            42,
            'bulk_updated',
            ['nome' => 'Nome anterior', 'senha' => 'nao-registrar'],
            ['nome' => 'Nome novo', 'senha' => 'nao-registrar'],
            requestId: 'ac7d77f1-0ae0-449d-9f67-fad43dc920fd',
            category: 'background-task',
        );

        $auditLog = AuditLog::query()->where('event', 'bulk_updated')->firstOrFail();

        $this->assertSame('Nome anterior', $auditLog->old_values['nome']);
        $this->assertSame('Nome novo', $auditLog->new_values['nome']);
        $this->assertArrayNotHasKey('senha', $auditLog->old_values);
        $this->assertSame('ac7d77f1-0ae0-449d-9f67-fad43dc920fd', $auditLog->request_id);
        $this->assertSame('background-task', $auditLog->category);
    }

    private function requestForRoute(string $method, string $name, string $requestId): Request
    {
        $request = Request::create('/'.$name, $method, [], [], [], [
            'REMOTE_ADDR' => '203.0.113.10',
            'HTTP_USER_AGENT' => 'Audit test client',
        ]);
        $route = new Route($method, $name, static fn (): string => 'ok');
        $route->name($name);
        $request->setRouteResolver(static fn (): Route => $route);
        $request->attributes->set('audit_request_id', $requestId);

        return $request;
    }

    private function createAcolhidoTable(): void
    {
        Schema::create('Acolhido', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nome')->nullable();
            $table->string('cpf')->nullable();
            $table->date('dataEntrada')->nullable();
            $table->string('sexo')->nullable();
            $table->string('status')->nullable();
            $table->string('endereco')->nullable();
        });
    }
}
