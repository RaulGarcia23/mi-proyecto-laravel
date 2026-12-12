<?php

namespace Tests\Feature;

use App\Models\AnioCofrade;
use App\Models\CuentaPortal;
use App\Models\Estacion;
use App\Models\Hermano;
use App\Models\Papeleta;
use App\Models\SitioCortejo;
use App\Models\SolicitudPapeleta;
use App\Models\Trono;
use App\Notifications\EnlaceAccesoPortal;
use App\Services\PortalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class PortalHermanosTest extends TestCase
{
    use RefreshDatabase;

    private AnioCofrade $anio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->anio = $this->anioActualConImporte();
    }

    public function test_un_invitado_va_al_acceso_de_hermanos(): void
    {
        $this->get('/portal')->assertRedirect(route('login'));
        $this->get('/portal/acceso')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Correo electrónico')->assertDontSee('Continuar con Google');
    }

    public function test_acceso_con_correo_y_contrasena(): void
    {
        $hermano = Hermano::factory()->create(['numero' => 7, 'email' => ' Ana@Correo.es ']);
        CuentaPortal::query()->create(['email' => 'ana@correo.es', 'password' => 'Secreta12345']);

        $this->post('/login', ['email' => 'ana@correo.es', 'password' => 'mala'])->assertSessionHasErrors('email');
        $this->assertGuest('portal');

        $this->post('/login', ['email' => 'ANA@correo.es', 'password' => 'Secreta12345'])->assertRedirect(route('portal.inicio'));
        $this->assertAuthenticated('portal');
        $this->assertGuest('web');
        $this->get('/portal')->assertOk()->assertSee($hermano->nombre_completo)->assertSee('Hermano nº 7');
        $this->get('/portal/acceso')->assertRedirect(route('portal.inicio'));
        $this->get('/login')->assertRedirect(route('portal.inicio'));
        $this->get('/gestion')->assertRedirect(route('login'));

        $this->post('/portal/salir')->assertRedirect(route('web.inicio'));
        $this->assertGuest('portal');
    }

    public function test_un_hermano_de_baja_no_puede_entrar(): void
    {
        Hermano::factory()->deBaja()->create(['email' => 'baja@correo.es']);
        CuentaPortal::query()->create(['email' => 'baja@correo.es', 'password' => 'Secreta12345']);

        $this->from('/login')->post('/login', ['email' => 'baja@correo.es', 'password' => 'Secreta12345'])
            ->assertRedirect('/login')
            ->assertSessionHas('error');
        $this->assertGuest('portal');
    }

    public function test_primer_acceso_con_enlace_por_correo(): void
    {
        Notification::fake();
        Hermano::factory()->create(['email' => 'luis@correo.es']);

        $this->post('/portal/acceso/enlace', ['email' => 'nadie@correo.es'])->assertSessionHas('ok');
        $this->assertSame(0, CuentaPortal::query()->count());
        Notification::assertNothingSent();

        $this->post('/portal/acceso/enlace', ['email' => 'Luis@Correo.es'])->assertSessionHas('ok');
        $cuenta = CuentaPortal::query()->sole();
        $this->assertSame('luis@correo.es', $cuenta->email);

        $token = null;
        Notification::assertSentTo($cuenta, EnlaceAccesoPortal::class, function (EnlaceAccesoPortal $aviso) use (&$token, $cuenta) {
            preg_match('#/portal/acceso/contrasena/([A-Za-z0-9]+)\?email=#', (string) $aviso->toMail($cuenta)->actionUrl, $partes);
            $token = $partes[1] ?? null;

            return $token !== null;
        });

        $this->get("/portal/acceso/contrasena/{$token}?email=luis@correo.es")->assertOk();
        $this->post('/portal/acceso/contrasena', ['token' => 'malo', 'email' => 'luis@correo.es', 'password' => 'NuevaClave123', 'password_confirmation' => 'NuevaClave123'])->assertSessionHas('error');
        $this->post('/portal/acceso/contrasena', ['token' => $token, 'email' => 'luis@correo.es', 'password' => 'NuevaClave123', 'password_confirmation' => 'NuevaClave123'])->assertRedirect(route('portal.inicio'));
        $this->assertAuthenticated('portal');
        $this->assertTrue(password_verify('NuevaClave123', (string) $cuenta->fresh()?->password));
    }

    public function test_si_el_servidor_de_correo_falla_se_avisa_sin_error(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.scheme' => null, 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1, 'mail.mailers.smtp.timeout' => 2]);
        Hermano::factory()->create(['email' => 'luis@correo.es']);

        $this->from('/portal/acceso/enlace')->post('/portal/acceso/enlace', ['email' => 'luis@correo.es'])
            ->assertRedirect('/portal/acceso/enlace')
            ->assertSessionHas('error', PortalService::ERROR_CORREO);
    }

    public function test_acceso_con_google_si_el_correo_es_de_un_hermano(): void
    {
        config(['services.google.client_id' => 'cliente', 'services.google.client_secret' => 'secreto']);
        Hermano::factory()->create(['email' => 'maria@gmail.com']);
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'token-acceso']),
            'openidconnect.googleapis.com/*' => Http::sequence()
                ->push(['email' => 'Maria@gmail.com', 'email_verified' => true])
                ->push(['email' => 'desconocido@gmail.com', 'email_verified' => true]),
        ]);

        $this->get('/login')->assertSee('Continuar con Google')->assertDontSee('Continuar con Microsoft');

        $redireccion = $this->get('/portal/acceso/google');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', (string) $redireccion->headers->get('Location'));
        $estado = session('portal.oauth.state');

        $this->get('/portal/acceso/google/vuelta?state=otro&code=abc')->assertRedirect(route('login'))->assertSessionHas('error');
        $this->assertGuest('portal');

        $this->get('/portal/acceso/google');
        $estado = session('portal.oauth.state');
        $this->get("/portal/acceso/google/vuelta?state={$estado}&code=abc")->assertRedirect(route('portal.inicio'));
        $this->assertAuthenticated('portal');
        $this->assertSame('maria@gmail.com', CuentaPortal::query()->sole()->email);
        Http::assertSent(fn ($peticion) => $peticion->url() === 'https://oauth2.googleapis.com/token' && $peticion['code'] === 'abc' && $peticion['code_verifier'] !== '');

        $this->post('/portal/salir');
        $this->get('/portal/acceso/google');
        $estado = session('portal.oauth.state');
        $this->get("/portal/acceso/google/vuelta?state={$estado}&code=def")
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'El correo desconocido@gmail.com no tiene ningún hermano asignado. Si eres hermano, regístralo en «¿Eres hermano pero nunca diste tu correo?» o pide en secretaría que lo añadan a tu ficha.');
        $this->assertGuest('portal');
    }

    public function test_microsoft_no_se_ofrece_con_tenant_multiempresa(): void
    {
        config(['services.microsoft.client_id' => 'cliente', 'services.microsoft.client_secret' => 'secreto', 'services.microsoft.tenant' => 'common']);
        $this->get('/login')->assertDontSee('Continuar con Microsoft');
        $this->get('/portal/acceso/microsoft')->assertNotFound();

        config(['services.microsoft.tenant' => 'consumers']);
        $this->get('/login')->assertSee('Continuar con Microsoft');
        $this->assertStringStartsWith('https://login.microsoftonline.com/consumers/oauth2/v2.0/authorize?', (string) $this->get('/portal/acceso/microsoft')->headers->get('Location'));
    }

    public function test_el_hermano_actualiza_solo_sus_datos_de_contacto(): void
    {
        $hermano = Hermano::factory()->create(['email' => 'pepe@correo.es', 'iban' => null]);
        $this->actingAs(CuentaPortal::query()->create(['email' => 'pepe@correo.es'])->refresh(), 'portal');

        $this->get('/portal/datos')->assertOk();
        $this->put('/portal/datos', ['domicilio' => '', 'localidad' => 'Jaén', 'provincia' => 'Jaén'])->assertSessionHasErrors('domicilio');
        $this->put('/portal/datos', [
            'telefono' => '600111222',
            'domicilio' => 'C/ Real 1',
            'codigo_postal' => '23680',
            'localidad' => 'Alcalá la Real',
            'provincia' => 'Jaén',
            'consentimiento_comunicaciones' => '1',
            'email' => 'otro@correo.es',
            'numero' => 999,
        ])->assertRedirect(route('portal.datos'));

        $hermano->refresh();
        $this->assertSame(['600111222', 'C/ Real 1', true, false, 'pepe@correo.es'], [$hermano->telefono, $hermano->domicilio, $hermano->consentimiento_comunicaciones, $hermano->consentimiento_imagen, $hermano->email]);
        $this->assertNotSame(999, $hermano->numero);
    }

    public function test_el_hermano_cambia_sus_datos_personales_y_su_cuenta_bancaria(): void
    {
        $hermano = Hermano::factory()->create(['email' => 'pepe@correo.es', 'iban' => 'ES9121000418450200051332', 'bic' => 'CAIXESBBXXX', 'fecha_mandato' => '2020-01-01']);
        $this->actingAs(CuentaPortal::query()->create(['email' => 'pepe@correo.es'])->refresh(), 'portal');
        $datos = [
            'nombre' => 'Ana', 'apellido1' => 'Ruiz', 'apellido2' => 'Gil', 'dni' => '12345678z', 'sexo' => 'M', 'fecha_nacimiento' => '1990-05-04',
            'domicilio' => 'C/ Real 1', 'localidad' => 'Jaén', 'provincia' => 'Jaén', 'iban' => '', 'titular_nombre' => '', 'titular_dni' => '',
        ];

        $this->get('/portal/datos')->assertOk()->assertSee('Cambiar el correo')->assertSee('Crear una contraseña');
        $this->put('/portal/datos', ['dni' => '12345678A'] + $datos)->assertSessionHasErrors('dni');
        $this->put('/portal/datos', ['iban' => 'ES00 1234'] + $datos)->assertSessionHasErrors('iban');
        $this->put('/portal/datos', $datos)->assertRedirect(route('portal.datos'));

        $hermano->refresh();
        $this->assertSame(['Ana', 'Ruiz', 'Gil', '12345678Z', 'M', '1990-05-04'], [$hermano->nombre, $hermano->apellido1, $hermano->apellido2, $hermano->dni, $hermano->sexo, $hermano->fecha_nacimiento?->toDateString()]);
        $this->assertSame(['ES9121000418450200051332', 'CAIXESBBXXX', '2020-01-01'], [$hermano->iban, $hermano->bic, $hermano->fecha_mandato?->toDateString()]);

        $this->put('/portal/datos', ['iban' => 'es76 2077 0024 0031 0257 5766', 'titular_nombre' => 'Luis Ruiz'] + $datos)->assertRedirect(route('portal.datos'));
        $hermano->refresh();
        $this->assertSame(['ES7620770024003102575766', null, now()->toDateString(), 'Luis Ruiz'], [$hermano->iban, $hermano->bic, $hermano->fecha_mandato?->toDateString(), $hermano->titular_nombre]);
    }

    public function test_el_hermano_cambia_su_correo_de_acceso(): void
    {
        $hermano = Hermano::factory()->create(['email' => 'pepe@correo.es']);
        $cuenta = CuentaPortal::query()->create(['email' => 'pepe@correo.es', 'password' => 'Secreta12345']);
        $this->actingAs($cuenta, 'portal');

        $this->put('/portal/datos/correo', ['email' => 'nuevo@correo.es', 'email_confirmation' => 'nuevo@correo.es', 'password_actual' => 'mala'])->assertSessionHasErrors('password_actual');
        $this->put('/portal/datos/correo', ['email' => 'nuevo@correo.es', 'email_confirmation' => 'otro@correo.es', 'password_actual' => 'Secreta12345'])->assertSessionHasErrors('email');
        $this->put('/portal/datos/correo', ['email' => 'Pepe@correo.es', 'email_confirmation' => 'Pepe@correo.es', 'password_actual' => 'Secreta12345'])->assertSessionHas('error', 'Ese ya es tu correo.');
        $this->put('/portal/datos/correo', ['email' => 'Nuevo@Correo.es', 'email_confirmation' => 'Nuevo@Correo.es', 'password_actual' => 'Secreta12345'])
            ->assertRedirect(route('portal.datos'))
            ->assertSessionHas('ok', 'Correo cambiado. A partir de ahora entra con nuevo@correo.es.');

        $this->assertSame(['nuevo@correo.es', 'nuevo@correo.es'], [$hermano->fresh()?->email, $cuenta->fresh()?->email]);
        $this->assertSame(1, CuentaPortal::query()->count());
        $this->get('/portal/datos')->assertOk()->assertSee('nuevo@correo.es');

        $this->post('/portal/salir');
        $this->post('/login', ['email' => 'nuevo@correo.es', 'password' => 'Secreta12345'])->assertRedirect(route('portal.inicio'));
    }

    public function test_con_correo_compartido_el_cambio_crea_una_cuenta_nueva_con_la_misma_contrasena(): void
    {
        $madre = Hermano::factory()->create(['numero' => 1, 'email' => 'familia@correo.es']);
        $hijo = Hermano::factory()->create(['numero' => 2, 'email' => 'familia@correo.es']);
        $familia = CuentaPortal::query()->create(['email' => 'familia@correo.es', 'password' => 'Secreta12345']);
        $this->actingAs($familia, 'portal');
        $this->post('/portal/hermano', ['hermano_id' => $hijo->id]);

        $this->put('/portal/datos/correo', ['email' => 'hijo@correo.es', 'email_confirmation' => 'hijo@correo.es', 'password_actual' => 'Secreta12345'])
            ->assertRedirect(route('portal.inicio'));

        $this->assertSame(['familia@correo.es', 'hijo@correo.es', 'familia@correo.es'], [$madre->fresh()?->email, $hijo->fresh()?->email, $familia->fresh()?->email]);
        $this->assertTrue(password_verify('Secreta12345', (string) CuentaPortal::query()->where('email', 'hijo@correo.es')->sole()->password));
        $this->get('/portal')->assertOk()->assertSee('Hermano nº 1');
    }

    public function test_un_correo_compartido_permite_elegir_hermano(): void
    {
        $madre = Hermano::factory()->create(['numero' => 1, 'email' => 'familia@correo.es']);
        $hijo = Hermano::factory()->create(['numero' => 2, 'email' => 'familia@correo.es']);
        $otro = Hermano::factory()->create(['numero' => 3, 'email' => 'otro@correo.es']);
        $this->actingAs(CuentaPortal::query()->create(['email' => 'familia@correo.es']), 'portal');

        $this->get('/portal')->assertOk()->assertSee('Ver como')->assertSee('Hermano nº 1');
        $this->post('/portal/hermano', ['hermano_id' => $hijo->id])->assertRedirect();
        $this->get('/portal')->assertSee('Hermano nº 2');
        $this->post('/portal/hermano', ['hermano_id' => $otro->id])->assertForbidden();
        $this->assertNotSame($madre->id, $hijo->id);
    }

    public function test_solicitar_papeleta_y_aceptarla_desde_gestion(): void
    {
        $palio = Trono::query()->create(['nombre' => 'Palio']);
        $cirio = SitioCortejo::query()->where('nombre', 'Cirio')->sole();
        $presidencia = SitioCortejo::query()->where('nombre', 'Presidencia')->sole();
        $hermano = Hermano::factory()->create(['numero' => 5, 'email' => 'eva@correo.es']);
        $otro = Hermano::factory()->create(['numero' => 6]);
        $estacion = Estacion::query()->create(['anio_cofrade_id' => $this->anio->id]);
        $cuenta = CuentaPortal::query()->create(['email' => 'eva@correo.es']);
        $this->actingAs($cuenta, 'portal');

        $this->get('/portal/papeleta')->assertOk()->assertSee('no está abierto el plazo');
        $this->post('/portal/papeleta', ['sitio_cortejo_id' => $cirio->id, 'trono_id' => $palio->id])->assertSessionHas('error', 'El plazo para solicitar la papeleta de sitio no está abierto.');

        $estacion->update(['solicitudes_desde' => now()->subDay()->toDateString(), 'solicitudes_hasta' => now()->addWeek()->toDateString()]);
        $this->get('/portal/papeleta')->assertOk()->assertSee('Enviar solicitud')->assertDontSee('Presidencia');
        $this->post('/portal/papeleta', ['sitio_cortejo_id' => $presidencia->id])->assertSessionHas('error', 'Ese sitio del cortejo no se puede solicitar desde la web.');
        $this->post('/portal/papeleta', ['sitio_cortejo_id' => $cirio->id])->assertSessionHas('error', 'Para «Cirio» tienes que elegir el paso.');
        $this->post('/portal/papeleta', ['sitio_cortejo_id' => $cirio->id, 'trono_id' => $palio->id, 'observaciones' => 'Junto a mi padre'])->assertSessionHas('ok');
        $this->post('/portal/papeleta', ['sitio_cortejo_id' => $cirio->id, 'trono_id' => $palio->id])->assertSessionHas('error');

        $solicitud = SolicitudPapeleta::query()->sole();
        $this->assertSame([$hermano->id, $cirio->id, $palio->id, 'pendiente'], [$solicitud->hermano_id, $solicitud->sitio_cortejo_id, $solicitud->trono_id, $solicitud->estado]);

        $this->entrarComo('consulta');
        $this->post("/papeletas/solicitudes/{$solicitud->id}/aceptar")->assertForbidden();

        $this->entrarComo('secretaria');
        $this->get('/papeletas')->assertOk()->assertSee('1 solicitud')->assertSee('Junto a mi padre');
        $this->post("/papeletas/solicitudes/{$solicitud->id}/aceptar", ['tramo' => 3])->assertSessionHas('ok');
        $this->post("/papeletas/solicitudes/{$solicitud->id}/aceptar")->assertSessionHas('error', 'Esta solicitud ya estaba revisada.');

        $papeleta = Papeleta::query()->sole();
        $this->assertSame([$hermano->id, $cirio->id, $palio->id, 3, false, 'Junto a mi padre'], [$papeleta->hermano_id, $papeleta->sitio_cortejo_id, $papeleta->trono_id, $papeleta->tramo, $papeleta->pagada, $papeleta->observaciones]);
        $this->assertSame(['aceptada', $papeleta->id], [$solicitud->fresh()?->estado, $solicitud->fresh()?->papeleta_id]);

        $ajena = Papeleta::query()->create(['estacion_id' => $estacion->id, 'hermano_id' => $otro->id, 'sitio_cortejo_id' => $cirio->id, 'trono_id' => $palio->id, 'numero' => 2]);
        $this->actingAs($cuenta, 'portal');
        $this->get('/portal/papeleta')->assertOk()->assertSee('nº '.$papeleta->numero);
        $this->get("/portal/papeleta/{$papeleta->id}/pdf")->assertOk();
        $this->get("/portal/papeleta/{$ajena->id}/pdf")->assertNotFound();
    }

    public function test_anular_y_rechazar_solicitudes(): void
    {
        $cruz = SitioCortejo::query()->where('nombre', 'Cruz de guía')->sole();
        Hermano::factory()->create(['email' => 'eva@correo.es']);
        Estacion::query()->create(['anio_cofrade_id' => $this->anio->id, 'solicitudes_desde' => now()->toDateString()]);
        $cuenta = CuentaPortal::query()->create(['email' => 'eva@correo.es']);
        $this->actingAs($cuenta, 'portal');

        $this->post('/portal/papeleta', ['sitio_cortejo_id' => $cruz->id])->assertSessionHas('ok');
        $this->delete('/portal/papeleta')->assertSessionHas('ok', 'Solicitud anulada.');
        $this->assertSame(0, SolicitudPapeleta::query()->count());

        $this->post('/portal/papeleta', ['sitio_cortejo_id' => $cruz->id])->assertSessionHas('ok');
        $solicitud = SolicitudPapeleta::query()->sole();

        $this->entrarComo('secretaria');
        $this->get('/papeletas')->assertSee('Motivo (lo verá el hermano)');
        $this->post("/papeletas/solicitudes/{$solicitud->id}/rechazar", ['motivo' => 'Ya está cubierta'])->assertSessionHas('ok');
        $this->assertSame(['rechazada', 'Ya está cubierta'], [$solicitud->fresh()?->estado, $solicitud->fresh()?->motivo]);

        $this->actingAs($cuenta, 'portal');
        $this->get('/portal/papeleta')->assertSee('Ya está cubierta');
        $this->post('/portal/papeleta', ['sitio_cortejo_id' => $cruz->id])->assertSessionHas('ok');
        $this->assertSame('pendiente', $solicitud->fresh()?->estado);
    }

    public function test_cambiar_contrasena_y_registro_de_accesos(): void
    {
        $hermano = Hermano::factory()->create(['email' => 'ana@correo.es']);
        $cuenta = CuentaPortal::query()->create(['email' => 'ana@correo.es', 'password' => 'Secreta12345']);

        $this->post('/login', ['email' => 'ana@correo.es', 'password' => 'Secreta12345'])->assertRedirect(route('portal.inicio'));
        $acceso = Activity::query()->where('log_name', 'portal')->sole();
        $this->assertSame(['Acceso a la zona de hermanos (contraseña)', $cuenta->id], [$acceso->description, $acceso->causer_id]);

        $this->get('/portal/contrasena')->assertOk()->assertSee('Contraseña actual');
        $this->put('/portal/contrasena', ['password_actual' => 'mala', 'password' => 'NuevaClave123', 'password_confirmation' => 'NuevaClave123'])->assertSessionHasErrors('password_actual');
        $this->put('/portal/contrasena', ['password_actual' => 'Secreta12345', 'password' => 'corta', 'password_confirmation' => 'corta'])->assertSessionHasErrors('password');
        $this->put('/portal/contrasena', ['password_actual' => 'Secreta12345', 'password' => 'NuevaClave123', 'password_confirmation' => 'NuevaClave123'])->assertSessionHas('ok');
        $this->assertTrue(password_verify('NuevaClave123', (string) $cuenta->fresh()?->password));

        $this->put('/portal/datos', ['telefono' => '611222333', 'domicilio' => 'C/ Nueva 2', 'localidad' => 'Jaén', 'provincia' => 'Jaén'])->assertRedirect();
        $cambio = Activity::query()->where('subject_type', $hermano->getMorphClass())->where('subject_id', $hermano->id)->where('event', 'updated')->latest('id')->firstOrFail();
        $this->assertSame([$cuenta->getMorphClass(), $cuenta->id], [$cambio->causer_type, $cambio->causer_id]);

        $this->entrarComo('secretaria');
        $this->get("/hermanos/{$hermano->id}")->assertOk()->assertSee('Último acceso')->assertSee('Acceso a la zona de hermanos (contraseña)')->assertSee('ana@correo.es (zona de hermanos)');
    }

    public function test_quien_entra_sin_contrasena_puede_crearla(): void
    {
        Hermano::factory()->create(['email' => 'pablo@correo.es']);
        $cuenta = CuentaPortal::query()->create(['email' => 'pablo@correo.es'])->refresh();
        $this->actingAs($cuenta, 'portal');

        $this->get('/portal/contrasena')->assertOk()->assertSee('Crear una contraseña')->assertDontSee('Contraseña actual');
        $this->put('/portal/contrasena', ['password' => 'NuevaClave123', 'password_confirmation' => 'NuevaClave123'])->assertSessionHas('ok');
        $this->assertTrue(password_verify('NuevaClave123', (string) $cuenta->fresh()?->password));
    }
}
