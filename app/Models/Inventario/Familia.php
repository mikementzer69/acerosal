<?php

namespace App\Models\Inventario;

use Illuminate\Database\Eloquent\Model;

class Familia extends Model
{
    protected $table = 'familias';
    protected $primaryKey = 'id_familia';

    public $timestamps = false;

    protected $fillable = [
        'id_empresa',
        'codigo',
        'nombre',
        'descripcion',
        'detalle_color',
        'ubicacion',
        'costo',
        'precio_lista',
        'precio_especial',
        'precio_autorizado',
        'inactivo'
    ];

    /* =============================
       INSERTAR
    ============================= */
    public static function insertar(array $d)
    {
        return self::create([
            'id_empresa'        => $d['id_empresa'] ?? session('idEmpresa'),
            'codigo'            => trim($d['codigo']),
            'nombre'            => trim($d['nombre']),
            'descripcion'       => $d['descripcion'] ?? '',
            'detalle_color'     => !empty($d['detalle_color']) ? $d['detalle_color'] : '#000000',
            'ubicacion'         => $d['ubicacion'] ?? null,
            'costo'             => isset($d['costo']) && $d['costo'] !== '' ? floatval($d['costo']) : 0,
            'precio_lista'      => isset($d['precio_lista']) && $d['precio_lista'] !== '' ? floatval($d['precio_lista']) : 0,
            'precio_especial'   => isset($d['precio_especial']) && $d['precio_especial'] !== '' ? floatval($d['precio_especial']) : 0,
            'precio_autorizado' => !empty($d['precio_autorizado']) ? $d['precio_autorizado'] : 'N',
            'inactivo'          => 0
        ]);
    }

    /* =============================
       ACTUALIZAR
    ============================= */
    public static function actualizarInline(int $id, array $d)
    {
        return self::where('id_familia', $id)
            ->where('id_empresa', session('idEmpresa'))
            ->update([
                'codigo'            => trim($d['codigo']),
                'nombre'            => trim($d['nombre']),
                'descripcion'       => $d['descripcion'] ?? '',
                'detalle_color'     => !empty($d['detalle_color']) ? $d['detalle_color'] : '#000000',
                'ubicacion'         => $d['ubicacion'] ?? null,
                'costo'             => isset($d['costo']) && $d['costo'] !== '' ? floatval($d['costo']) : 0,
                'precio_lista'      => isset($d['precio_lista']) && $d['precio_lista'] !== '' ? floatval($d['precio_lista']) : 0,
                'precio_especial'   => isset($d['precio_especial']) && $d['precio_especial'] !== '' ? floatval($d['precio_especial']) : 0,
                'precio_autorizado' => !empty($d['precio_autorizado']) ? $d['precio_autorizado'] : 'N'
            ]);
    }

    /* =============================
       BORRADO LÓGICO
    ============================= */
    public static function eliminarLogico(int $id)
    {
        return self::where('id_familia', $id)
            ->where('id_empresa', session('idEmpresa'))
            ->update(['inactivo' => 1]);
    }

    /* =============================
       LISTAR CON BÚSQUEDA Y PÁGINA
    ============================= */
public static function buscarConPaginacion(string $nombre = null, int $limit = 10)
{
    $nombre = $nombre ?? ''; // fuerza string

    return self::where('id_empresa', session('idEmpresa'))
        ->where('inactivo', 0)
        ->when($nombre !== '', function ($q) use ($nombre) {
            $q->where('nombre', 'LIKE', "%{$nombre}%");
        })
        ->orderBy('nombre', 'ASC')
        ->paginate($limit);
}


    /* =============================
       TODOS (incluye inactivos)
    ============================= */
    public static function obtenerTodosIncluyendoEliminados()
    {
        return self::where('id_empresa', session('idEmpresa'))
            ->orderBy('inactivo', 'ASC')
            ->orderBy('nombre', 'ASC')
            ->get();
    }
}
