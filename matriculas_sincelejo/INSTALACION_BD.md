# 🚀 GUÍA DE INSTALACIÓN - BASE DE DATOS
## Sistema de Matrículas Sincelejo

Esta guía te ayudará a reconstruir y configurar correctamente la base de datos del sistema de matrículas.

## 📋 REQUISITOS PREVIOS

- **XAMPP** instalado y funcionando
- **MySQL** activo en el puerto 3306
- **PHP 7.4+** con extensiones PDO y MySQL
- **Navegador web** para acceder al sistema

## 🔧 PASOS DE INSTALACIÓN

### Paso 1: Preparar el entorno
1. Asegúrate de que XAMPP esté ejecutándose
2. Abre phpMyAdmin: `http://localhost/phpmyadmin`
3. Verifica que MySQL esté funcionando correctamente

### Paso 2: Instalación automática (RECOMENDADO)
```bash
# Ejecutar desde la línea de comandos en la carpeta del proyecto
php instalar_base_datos.php
```

### Paso 3: Instalación manual (ALTERNATIVA)
Si prefieres hacer la instalación manualmente:

1. **Crear la base de datos:**
   ```sql
   CREATE DATABASE matriculas_sincelejo 
   DEFAULT CHARACTER SET utf8mb4 
   COLLATE utf8mb4_unicode_ci;
   ```

2. **Importar el script SQL:**
   - Abre phpMyAdmin
   - Selecciona la base de datos `matriculas_sincelejo`
   - Ve a la pestaña "Importar"
   - Selecciona el archivo `database_schema.sql`
   - Haz clic en "Continuar"

3. **Insertar datos de ejemplo:**
   ```bash
   php insertar_datos_ejemplo.php
   ```

### Paso 4: Verificar la instalación
```bash
php probar_instalacion.php
```

## 📊 ESTRUCTURA DE LA BASE DE DATOS

### Tablas principales:
- **`usuarios`** - Administradores del sistema
- **`colegios`** - Información de instituciones educativas
- **`cupos`** - Cupos disponibles por grado
- **`preinscripciones`** - Solicitudes de matrícula
- **`calificaciones`** - Opiniones y calificaciones
- **`password_resets`** - Tokens para recuperación de contraseñas

### Relaciones:
- `colegios` → `cupos` (1:N)
- `colegios` → `preinscripciones` (1:N)
- `colegios` → `calificaciones` (1:N)
- `usuarios` → `preinscripciones` (1:N) - para revisores

## 🔑 CREDENCIALES DE ACCESO

### Usuario Administrador Principal:
- **Usuario:** `admin_secretaria`
- **Contraseña:** `admin123`
- **Email:** `admin@sincelejo.edu.co`
- **Rol:** Administrador de Secretaría

### URLs del Sistema:
- **Panel Administrativo:** `http://localhost/matriculas_sincelejo/admin/login.php`
- **Panel Visitante:** `http://localhost/matriculas_sincelejo/dashboard_visitante.php`
- **API:** `http://localhost/matriculas_sincelejo/api/`

## 🛠️ CONFIGURACIÓN ADICIONAL

### 1. Configurar correo electrónico
Edita el archivo `config/smtp.php` con tus credenciales de correo:

```php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'tu-email@gmail.com');
define('SMTP_PASSWORD', 'tu-contraseña');
```

### 2. Configurar permisos de archivos
Asegúrate de que los directorios tengan permisos de escritura:
```bash
chmod 755 uploads/
chmod 755 api/uploads/
```

### 3. Configurar base de datos (si es necesario)
Edita `config/database.php` si tus credenciales de MySQL son diferentes:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'matriculas_sincelejo');
```

## 🔍 SOLUCIÓN DE PROBLEMAS

### Error: "No se puede conectar a MySQL"
- Verifica que XAMPP esté ejecutándose
- Revisa que MySQL esté activo en el puerto 3306
- Confirma las credenciales en `config/database.php`

### Error: "Base de datos no existe"
- Ejecuta el script de instalación automática
- O crea manualmente la base de datos en phpMyAdmin

### Error: "Tablas no encontradas"
- Verifica que el script SQL se ejecutó completamente
- Revisa los logs de MySQL para errores específicos

### Error: "Permisos denegados"
- Verifica los permisos de los directorios `uploads/`
- Asegúrate de que PHP tenga permisos de escritura

## 📈 MANTENIMIENTO

### Backup de la base de datos:
```bash
mysqldump -u root -p matriculas_sincelejo > backup_$(date +%Y%m%d).sql
```

### Limpiar tokens expirados:
```sql
DELETE FROM password_resets WHERE expires_at < NOW();
```

### Verificar integridad:
```bash
php probar_instalacion.php
```

## 🆘 SOPORTE

Si encuentras problemas:

1. **Revisa los logs de error de PHP y MySQL**
2. **Ejecuta el script de verificación:** `php probar_instalacion.php`
3. **Verifica la configuración de XAMPP**
4. **Consulta la documentación de MySQL**

## 📝 NOTAS IMPORTANTES

- ⚠️ **Cambia la contraseña del administrador** después del primer login
- 🔒 **Configura el servidor de correo** para funcionalidades completas
- 💾 **Haz backups regulares** de la base de datos
- 🔄 **Mantén actualizado** el sistema y las dependencias

---

**¡Sistema listo para usar!** 🎉

Para más información, consulta la documentación del proyecto o contacta al administrador del sistema.

