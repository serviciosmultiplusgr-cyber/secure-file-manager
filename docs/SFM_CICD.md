# Secure File Manager · CI y despliegue a pruebas

## Qué cambia
El directorio archivo es el sitio de pruebas. El worktree hermano archivo-dev utiliza otra copia de los archivos y comparte la historia Git. No comparte .env, vendor ni storage. Los cambios normales en archivo-dev no afectan al sitio servido. Ambas carpetas siguen bajo la misma cuenta y no son una frontera de seguridad. No ejecutar contribuciones sin revisar en el hosting. No copiar secretos, documentos, vendor ni la BD de staging a desarrollo. En el servidor no se necesitan Docker ni un runner instalado.

El workflow .github/workflows/sfm.yml corre en push, pull_request hacia main y ejecución manual. Un push con PR abierto puede originar dos verificaciones. En un runner hospedado, PHP 8.2 instala el lock, valida Composer, compila las vistas Blade, valida PHP y Bash, ejecuta PHPStan nivel 3, PHPUnit aislado en SQLite y Composer Audit de dependencias de ejecución. El CSS es directo. Las acciones están fijadas por commit. Actualizar estas referencias mediante PR. No se ha probado el workflow en GitHub hasta que Actions confirme su primera ejecución. Recomendar como control obligatorio calidad en las reglas de main tras el primer éxito. Limitar cambios en .github/workflows y ops a personas de confianza.

## Instalación inicial en Hostinger
Usar main limpia y sincronizada tras PR 6. Verificar que el directorio hermano esté permitido en el plan y quede fuera de public_html. Ejecutar por separado y detenerse ante errores. Si el worktree ya existe, entrar allí sin volver a crearlo.

    cd ~/domains/it.datasoftech.net/archivo
    git status -sb
    git worktree list
    git worktree add -b feature/ci-cd ../archivo-dev main
    cd ../archivo-dev
    git branch --show-current

Subir el ZIP a archivo-dev sin extraerlo en el administrador de archivos.

    mkdir -p ~/sfm-paquetes/ci7
    mv SFM_Laravel12_CICD.zip ~/sfm-paquetes/ci7/
    unzip -t ~/sfm-paquetes/ci7/SFM_Laravel12_CICD.zip
    unzip -p ~/sfm-paquetes/ci7/SFM_Laravel12_CICD.zip ci-cd.patch > ~/sfm-paquetes/ci7/ci-cd.patch
    git apply --check ~/sfm-paquetes/ci7/ci-cd.patch && git apply ~/sfm-paquetes/ci7/ci-cd.patch
    bash -n ops/deploy-staging.sh
    git status -uall
    git diff --check

Revisar los seis archivos antes de confirmar.

    git add composer.lock
    git commit -m "fix(deps): actualizar email-validator y commonmark"
    git add app/Models/User.php app/Services/Administration.php
    git commit -m "refactor(admin): precisar tipos para el análisis estático"
    git add .github/workflows/sfm.yml ops/deploy-staging.sh docs/SFM_CICD.md
    git diff --cached --check
    git commit -m "ci: validar Laravel y desplegar main en staging"
    git push -u origin feature/ci-cd

Si GitHub rechaza la escritura de workflows, conserva todos los commits y revisa el método de autenticación. No incrustar tokens en Git. Abrir PR contra main y examinar el job calidad. El job staging debe quedar omitido en ramas y PR. No integrar si falla calidad.

## Activar CD únicamente tras validar la integración
Antes del primer merge comprobar desde una sesión SSH nueva, sin abrir una shell interactiva adicional, que el PATH habilita bash, git, composer 2, php 8.2, curl y flock y que git fetch origin funciona sin pedir contraseña en archivo. La clave existente de GitHub puede necesitar configuración local core.sshCommand. Si composer en ese host se llama composer2, adaptar el script y probarlo antes de instalar. El servidor debe permitir conexiones entrantes desde GitHub Actions y comandos restringidos en authorized_keys. Si no lo permite dejar desactivado CD y revisar con el proveedor. No abrir acceso SSH general al runner.

1. Crear en GitHub Settings > Environments el entorno staging. Limitar despliegues a main. En Settings > Actions comprobar que las acciones del archivo estén permitidas. No activar todavía la variable de despliegue.
2. Tras revisar el script en archivo-dev instalar una copia fija independiente del checkout. Ejecutar desde archivo-dev.

       install -d -m 700 "$HOME/.sfm"
       install -m 700 ops/deploy-staging.sh "$HOME/.sfm/deploy-staging.sh"
       bash -n "$HOME/.sfm/deploy-staging.sh"

   Este archivo es el punto de entrada de confianza. Si cambia en otro PR, revisar y reinstalar explícitamente. No enlazarlo a la rama de trabajo.
3. En un equipo de confianza generar una clave Ed25519 dedicada al despliegue desatendido con un nombre nuevo, fuera de cualquier repositorio. Usar ssh-keygen -t ed25519 -f sfm_staging_ci -C sfm-staging-ci y no sobrescribir claves previas. Para el workflow entregado se necesita una clave dedicada sin frase de paso, restringida por comando. Nunca reutilizar la clave con que Hostinger publica en GitHub. Guardar la privada únicamente como secreto del entorno y en un almacén seguro.
4. Respaldar el archivo authorized_keys existente. Añadir UNA línea al final de ~/.ssh/authorized_keys sin alterar las claves de acceso interactivo. Reemplazar RUTA_ABSOLUTA por el valor exacto de echo "$HOME" y CLAVE_PUBLICA por la línea completa del archivo .pub. Preservar permisos 700 para ~/.ssh y 600 para authorized_keys. Mantener abierta la sesión existente y verificar por separado el acceso normal.

       restrict,command="RUTA_ABSOLUTA/.sfm/deploy-staging.sh" CLAVE_PUBLICA

   Probar desde el equipo de confianza con esa clave y el comando remoto prueba. Debe fallar con código 64. Si abre una shell o ejecuta comandos arbitrarios, retirar la línea y detener la activación. Si el plan no soporta restrict, no quitar la restricción para conseguir acceso.
5. Obtener la clave de host SSH verificada con el proveedor o una conexión previamente comprobada. Usar el mismo hostname y puerto de hPanel. SFM_KNOWN_HOSTS requiere la línea de clave pública de servidor de known_hosts, no solo la huella SHA256. Para puerto distinto de 22 la primera columna se escribe [host]:puerto. No confiar automáticamente en el resultado de ssh-keyscan.
6. Crear los cinco secretos del entorno staging. SFM_HOST es el host SSH sin protocolo. SFM_PORT es el puerto SSH numérico. SFM_USER es el usuario SSH. SFM_SSH_KEY es la clave privada de despliegue completa, incluidas las líneas de cabecera y cierre. SFM_KNOWN_HOSTS contiene la línea verificada. No publicar secretos ni agregarlos a .env de Laravel.
7. Comprobar que APP_ENV=staging y APP_DEBUG=false en archivo, que la rama activa allí sea main limpia, que /health devuelva 200 y que exista respaldo de BD, .env y archivos privados. Definir SFM_DEPLOY_ENABLED con valor true como VARIABLE DE REPOSITORIO en Settings > Secrets and variables > Actions > Variables. No ponerla como secreto ni como variable de entorno staging porque se evalúa antes de iniciar el job.
8. Integrar el PR en main. Revisar Actions. Solo el job de main con calidad exitosa debe invocar SSH. Si ya se integró con la variable apagada, activarla y ejecutar Run workflow sobre main. Evitar git pull manual durante el despliegue. Verificar git rev-parse HEAD en archivo contra el SHA de la ejecución y comprobar /health. No hay programación de monitoreo externo.

## Operación y recuperación
El script requiere un SHA de 40 dígitos hexadecimales igual a la punta remota, main limpia, avance rápido, staging y bloqueo exclusivo. Usa mantenimiento breve, Composer con dependencias dev para conservar PHPUnit en pruebas, migraciones, compilación de vistas y tres intentos de salud. El estado verde de /health comprueba dependencias, no sustituye las pruebas funcionales. La clave restringida tampoco impide que código integrado en main ejecute tareas con permisos del usuario del hosting. Proteger la rama y revisar cada cambio.

Si el control de salud falla, intenta recuperar el código y dependencias anteriores en HEAD separado. La BD no se revierte. Para futuras migraciones emplear cambios compatibles con la versión anterior. Si falla una migración, se deja el sitio en mantenimiento para diagnóstico. Un corte forzado, falta de espacio o fallo de Composer puede requerir recuperación manual. Desactivar SFM_DEPLOY_ENABLED, revisar el log del job y ejecutar git status, git log -1, php artisan migrate:status en archivo. No hacer reset forzado ni migrate:fresh. Resolver el incidente en una rama, revisar, integrar y verificar la compatibilidad de BD antes de reanudar. Si quedó HEAD separado, regresar a main solo después de preparar una versión corregida. Validar composer install, php artisan view:cache, php artisan up y curl -i https://it.datasoftech.net/health. Registrar el incidente y el SHA restaurado.
