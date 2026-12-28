# Operación · Secure File Manager

## Señales
GET /up comprueba el arranque de Laravel. GET /health verifica la lectura de la estructura audit_logs.admin_subject en la base configurada y la escritura, lectura y eliminación de una pequeña sonda privada de nombre aleatorio en storage/app/sfm-private. No crea el directorio si falta. Rechaza enlaces simbólicos en esa ubicación. No modifica documentos ni filas de negocio. No requiere sesión ni emite cookies de sesión. Comprueba dependencias en cada llamada. Un éxito no garantiza capacidad para archivos de 20 MiB ni prueba la escritura en BD.

El monitor externo debe comprobar por HTTPS el código 200 y el JSON {"status":"ok"}. Si una dependencia falla se espera 503 con {"status":"unavailable"}. Los detalles quedan en el registro privado. También tratar como fallo un timeout, un 5xx del proxy o un 200 con contenido diferente. Los fallos anteriores al arranque de Laravel pueden no generar un identificador. Propuesta para staging: una petición por minuto, timeout de 10 s y alerta tras tres fallos consecutivos. No hay monitor externo contratado ni configurado. En producción limitar el tráfico de esta ruta desde el proxy o proveedor y excluirla de cachés.

## Diagnóstico por SSH
Desde archivo, ejecutar

    curl -sS --max-time 10 -i https://it.datasoftech.net/health
    tail -n 3 "storage/logs/sfm-http-$(date -u +%F).log"

Conserva X-Request-ID. Para buscar un incidente concreto en registros diarios cambia UUID por el valor recibido.

    grep -F 'UUID' storage/logs/sfm-http-*.log

El registro técnico añade fecha, nivel, context.request_id, método, plantilla de ruta, código HTTP y milisegundos hasta construir la respuesta. No mide la transferencia completa de descargas. El nivel es INFO para 2xx/3xx, WARNING para 4xx y ERROR para 5xx. Solo /health añade context.checks. Los eventos funcionales de audit_logs que se generen en la misma petición usan el mismo UUID. El registro técnico no copia cuerpos, parámetros de búsqueda, IP, cookies ni credenciales. El canal de excepciones original de Laravel sigue sujeto a su configuración independiente. Mantener APP_DEBUG=false.

- database=false. Revisar disponibilidad del servicio, credenciales privadas y php artisan migrate:status. Confirmar 000006 del PR 5. No reinicializar la BD.
- storage=false. Revisar la cuota del plan, permisos del usuario web, que exista storage/app/sfm-private y que sea el volumen esperado. No publicar el directorio ni usar permisos 777.
- Sin archivo de log. Revisar storage/logs, espacio libre y registros PHP del proveedor. El marcador sfm_request_log_failed indica fallo del registro técnico. La rotación de Monolog conserva hasta 14 archivos diarios por defecto. SFM_LOG_DAYS en .env permite ajustar de 1 a 90. Ejecutar php artisan config:clear si se modifica. La rotación no limita el tamaño diario. Vigilar la cuota.
- Escalar al responsable de guardia si no se recupera. Documentar hora UTC, UUID y causa. No enviar datos personales o secretos a GitHub.

## Límites y pruebas
ObservabilityTest usa SQLite temporal y un directorio aislado. Simula fallo de conexión, ausencia de almacenamiento y error de E/S. Comprueba la correlación del identificador y la exclusión de valores de entrada del registro técnico. No interrumpir la base alojada ni cambiar permisos de los archivos de usuarios para provocar un fallo.
