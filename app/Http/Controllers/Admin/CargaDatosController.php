<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BitacoraAcceso;
use App\Models\Corte;
use App\Models\Importacion;
use App\Models\PerfilImportacion;
use App\Models\Prediccion;
use App\Models\RegistroAcademico;
use App\Services\ImportadorCsv;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Carga de datos en una sola vista:
 * subir → revisar (vista previa y errores) → confirmar o cancelar,
 * más el catálogo de perfiles de importación (mapeo de columnas).
 */
class CargaDatosController extends Controller
{
    public function __construct(private ImportadorCsv $importador) {}

    public function index(Request $request): View
    {
        $cortes = Corte::with('periodo')->orderByDesc('fecha_corte')->get();
        $perfiles = PerfilImportacion::orderBy('nombre')->get();
        $historial = Importacion::with(['corte.periodo', 'usuario'])->latest()->limit(15)->get();

        // Paso 2: revisión de un archivo subido
        $revision = null;
        $vistaPrevia = [];
        if ($request->filled('revisar')) {
            $revision = Importacion::with(['corte.periodo', 'perfil', 'errores'])
                ->whereIn('estado', ['validando', 'con_errores'])
                ->find($request->integer('revisar'));

            if ($revision && Storage::disk('local')->exists($this->ruta($revision))) {
                $vistaPrevia = array_slice($this->analizar($revision)['filas'], 0, 8);
            }
        }

        return view('admin.carga.index', compact('cortes', 'perfiles', 'historial', 'revision', 'vistaPrevia'));
    }

    /** Paso 1: subir y validar el archivo (todavía no se guarda en registros_academicos). */
    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'corte_id' => ['required', 'exists:cortes,id'],
            'perfil_importacion_id' => ['nullable', 'exists:perfiles_importacion,id'],
            'tipo' => ['required', 'in:corte,historico'],
            'archivo' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ], [], ['archivo' => 'archivo', 'corte_id' => 'corte', 'perfil_importacion_id' => 'perfil']);

        if ($this->corteTienePredicciones($datos['corte_id'])) {
            return back()->withInput()->with('error', 'Ese corte ya tiene predicciones calculadas: sus datos ya no se pueden reemplazar. Crea un corte nuevo en Periodos y cortes.');
        }

        $archivo = $request->file('archivo');
        $hash = hash_file('sha256', $archivo->getRealPath());

        // R12: el mismo archivo no se importa dos veces en el mismo corte
        $previa = Importacion::where('corte_id', $datos['corte_id'])->where('hash_archivo', $hash)->first();
        if ($previa?->estado === 'importada') {
            return back()->with('error', 'Ese archivo ya se importó en este corte.');
        }
        if ($previa && in_array($previa->estado, ['validando', 'con_errores'], true)) {
            return redirect()->route('admin.carga.index', ['revisar' => $previa->id])->with('ok', 'Ese archivo ya estaba subido; aquí está su revisión.');
        }
        $previa?->delete(); // era una carga cancelada

        $importacion = new Importacion([
            ...$datos,
            'user_id' => $request->user()->id,
            'nombre_archivo' => $archivo->getClientOriginalName(),
            'hash_archivo' => $hash,
        ]);
        $archivo->storeAs('importaciones', $hash . '.csv', 'local');

        $resultado = $this->analizar($importacion);

        DB::transaction(function () use ($importacion, $resultado) {
            $importacion->fill([
                'estado' => $resultado['errores'] ? 'con_errores' : 'validando',
                'filas_validas' => count($resultado['filas']),
                'filas_error' => count(array_unique(array_column($resultado['errores'], 'fila'))),
            ])->save();

            // Se guardan hasta 500 errores para mostrarlos en la revisión
            $importacion->errores()->createMany(array_slice($resultado['errores'], 0, 500));
        });

        return redirect()->route('admin.carga.index', ['revisar' => $importacion->id]);
    }

    /** Paso 3: guardar las filas válidas en registros_academicos, todo o nada. */
    public function confirmar(Request $request, Importacion $importacion): RedirectResponse
    {
        if (! in_array($importacion->estado, ['validando', 'con_errores'], true)) {
            return redirect()->route('admin.carga.index')->with('error', 'Esa carga ya fue procesada.');
        }
        if ($this->corteTienePredicciones($importacion->corte_id)) {
            return back()->with('error', 'Ese corte ya tiene predicciones: no se pueden reemplazar sus datos.');
        }

        $filas = $this->analizar($importacion)['filas'];

        DB::transaction(function () use ($importacion, $filas) {
            foreach ($filas as $fila) {
                $valores = collect($fila)->except(['fila', 'matricula', 'alumno_id'])->all();
                RegistroAcademico::updateOrCreate(
                    ['alumno_id' => $fila['alumno_id'], 'corte_id' => $importacion->corte_id],
                    [...$valores, 'importacion_id' => $importacion->id],
                );
            }
            $importacion->update(['estado' => 'importada', 'filas_validas' => count($filas)]);
            BitacoraAcceso::registrar('importar');
        });

        return redirect()->route('admin.carga.index')
            ->with('ok', count($filas) . ' registros importados en ' . $importacion->corte->etiqueta() . '.');
    }

    public function cancelar(Importacion $importacion): RedirectResponse
    {
        if ($importacion->estado === 'importada') {
            return back()->with('error', 'Una carga importada no se puede cancelar.');
        }

        Storage::disk('local')->delete($this->ruta($importacion));
        $importacion->update(['estado' => 'cancelada']);

        return redirect()->route('admin.carga.index')->with('ok', 'Carga cancelada.');
    }

    /** Plantilla CSV con los nombres de columna de SATDE. */
    public function plantilla(): StreamedResponse
    {
        return response()->streamDownload(function () {
            echo "\xEF\xBB\xBF" . implode(',', array_keys(ImportadorCsv::CAMPOS)) . "\n";
            echo "21130457,7.1,6,3,3,68,72,0,25,si,2,no,20,\n";
        }, 'plantilla_satde.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ---------------- Perfiles de importación ----------------

    public function guardarPerfil(Request $request): RedirectResponse
    {
        PerfilImportacion::create([...$this->validarPerfil($request), 'user_id' => $request->user()->id]);

        return back()->with('ok', 'Perfil de importación guardado.');
    }

    public function actualizarPerfil(Request $request, PerfilImportacion $perfil): RedirectResponse
    {
        $perfil->update($this->validarPerfil($request, $perfil));

        return back()->with('ok', 'Perfil de importación actualizado.');
    }

    public function eliminarPerfil(PerfilImportacion $perfil): RedirectResponse
    {
        $perfil->delete(); // las cargas que lo usaron quedan con perfil vacío (SET NULL)

        return back()->with('ok', 'Perfil eliminado.');
    }

    // ---------------- Apoyo ----------------

    /** @return array{nombre: string, mapeo: array<string,string>} */
    private function validarPerfil(Request $request, ?PerfilImportacion $perfil = null): array
    {
        $reglas = [
            'nombre' => ['required', 'string', 'max:80', Rule::unique('perfiles_importacion', 'nombre')->ignore($perfil)],
            'columnas.matricula' => ['required', 'string', 'max:60'],
        ];
        foreach (array_keys(ImportadorCsv::CAMPOS) as $campo) {
            $reglas["columnas.$campo"] ??= ['nullable', 'string', 'max:60'];
        }
        $datos = $request->validate($reglas, [
            'columnas.matricula.required' => 'Indica en qué columna del archivo viene la matrícula.',
        ]);

        // Se guarda como columna del archivo => campo de SATDE
        $mapeo = [];
        foreach (array_filter($datos['columnas'] ?? []) as $campo => $columna) {
            $clave = mb_strtoupper(trim($columna));
            if (isset($mapeo[$clave])) {
                back()->withInput()->withErrors(["columnas.$campo" => "La columna $columna ya está asignada a otro dato."])->throwResponse();
            }
            $mapeo[$clave] = $campo;
        }

        return ['nombre' => $datos['nombre'], 'mapeo' => $mapeo];
    }

    private function analizar(Importacion $importacion): array
    {
        return $this->importador->analizar(
            Storage::disk('local')->path($this->ruta($importacion)),
            $importacion->perfil?->mapeo ?? [],
            $importacion->tipo,
        );
    }

    private function ruta(Importacion $importacion): string
    {
        return "importaciones/{$importacion->hash_archivo}.csv";
    }

    private function corteTienePredicciones(int|string $corteId): bool
    {
        return Prediccion::where('corte_id', $corteId)->exists();
    }
}
