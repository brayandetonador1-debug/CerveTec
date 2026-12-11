# CerveTec — Sistema de gestión

Proyecto web con HTML/JavaScript, PHP y MySQL.

## Requisitos
- XAMPP con Apache, PHP y MySQL/MariaDB.
- Navegador web.
- Git y una cuenta de GitHub para publicar el repositorio.

## Estructura
- `public/index.html`: interfaz del sistema.
- `public/api.php`: API PHP que recibe las operaciones de la interfaz.
- `config/database.php`: credenciales de conexión MySQL.
- `database/cervetec.sql`: creación de la base de datos y tablas.

## Instalación local con XAMPP
1. Copia la carpeta `CerveTec` dentro de `C:\xampp\htdocs\`.
2. Abre XAMPP Control Panel e inicia **Apache** y **MySQL**.
3. Entra a `http://localhost/phpmyadmin`.
4. Selecciona la pestaña **Importar**, elige `database/cervetec.sql` y ejecuta la importación.
   - Alternativamente abre el archivo SQL y ejecútalo en la pestaña SQL.
5. Copia `config/database.example.php` y renombra la copia como `database.php`. Abre `config/database.php`. En una instalación XAMPP típica, el usuario es `root` y la contraseña está vacía; ajusta los valores si tu instalación usa otros. Este archivo está excluido de Git para no publicar credenciales.
6. Abre `http://localhost/CerveTec/public/`.
7. En el indicador de base de datos, comprueba que la API esté configurada con `api.php` y activa la sincronización si fuera necesario.

## Qué se guarda en MySQL
Las tablas principales del diseño son `usuarios`, `proveedores`, `marcas`, `inventario_envases`, `recepciones` y `ventas_importadas`.
Se agregan `resurtido_semanal` y `surtidores_agenda` para persistir los módulos que ya existen en la interfaz proporcionada.

## Importante
- La interfaz actual administra resurtido, envases y agenda de surtidores. No contiene todavía formularios para administrar usuarios, recepciones ni importar ventas CSV; las tablas están creadas para esas siguientes etapas.
- No subas contraseñas reales, respaldos con información privada ni credenciales de producción a GitHub.
- La configuración incluida es para desarrollo local. Para publicar el sistema en Internet, configura credenciales seguras, HTTPS, autenticación, autorización y protección CSRF.
- La API actual no reemplaza un sistema completo de autenticación/roles. La tabla `usuarios` está preparada para implementarlo posteriormente.
