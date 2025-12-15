 <?php


return [
    'director' => [
        'dashboard_director.php',
        'index.php',
        
        // Gestión de usuarios
        'gestionar_usuarios.php',
        'configuracion.php',
        'solicitudes_director.php',
        'gestionar_cursos.php',
        'gestionar_matriculas.php',
        'comunicados.php',
        'horarios.php',
        
    ],

    'docente' => [
        // Dashboard
        'dashboard_docente.php',
        'registrar_notas.php',
        'configuracion.php',
        'mis_alumnos.php',
        'mis_notas.php',
        'exportar_notas.php',
        'solicitudes_docente.php',
        'horarios.php',
        'comunicados_receptor.php',
        
    ],
    'tutor'=> [
        'dashboard_tutor.php',
        'configuracion.php',
        'mis_hijos.php',
        'rendimiento.php',
        'analisis_cursos.php',
        'comunicados_receptor.php',
        'horarios.php',
    ]
];

/**
 * NOTAS PARA MANTENIMIENTO:
 * 
 * 1. Siempre agregar nuevas páginas aquí cuando se creen
 * 2. Revisar permisos cuando se modifiquen funcionalidades
 * 3. Cada rol debe incluir 'mi_perfil.php' y 'cambiar_password.php'
 * 4. Los dashboards deben ser específicos por rol
 * 5. 'index.php' permite acceso general después del login
 * 
 * JERARQUÍA DE PERMISOS (mayor a menor):
 * administrador > gerente > supervisor > vendedor > cajero > auditor
 */
?>