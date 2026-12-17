# PROMPT MAESTRO — APP MÓVIL FLUTTER: MESA DE PARTES VIRTUAL (IESTP ESPINAR)

## 1. ROL Y OBJETIVO

Actúa como **arquitecto senior de Flutter (Android, iOS y Web) y diseñador UI/UX especializado en aplicaciones institucionales y de gobierno digital**.

Construye una aplicación móvil completa en **Flutter 3.x (Material 3)** para la **Mesa de Partes Virtual del Instituto de Educación Superior Tecnológico Público Espinar (IESTP ESPINAR)**, conectada **exclusivamente a la API Pública REST** ya desplegada en producción.

> **ALCANCE ESTRICTO:**
> - Esta aplicación es **100% para ciudadanos, estudiantes, egresados y entidades externas**.
> - **NO** incluye login de funcionarios, intranet, panel de administración, derivaciones ni gestión interna.
> - Todo el flujo funciona sin autenticación ni captcha: presentar trámites con archivos/fotos, autocompletar datos por DNI/RUC, generar/compartir cargo oficial con QR y hacer seguimiento en línea en tiempo real.

---

## 2. IDENTIDAD VISUAL, PALETA DE COLORES Y TIPOGRAFÍA (UI DESIGN SYSTEM)

La aplicación debe cargar dinámicamente el branding institucional desde `GET /api/v1/config` al iniciar y usar los siguientes valores oficiales como **tema base / fallback inmediato** (idénticos al portal web oficial):

### 2.1 Paleta de Colores (Light Theme Institucional)

| Token | Hex | Uso principal |
|---|---|---|
| `primary` | `#0B4F8A` | AppBar/CTA principal, títulos clave, badges institucionales, indicador activo |
| `primaryDark` | `#083C6A` | Estado hover/pressed de botones primarios y gradientes |
| `primarySubtle` | `#1A0B4F8A` (10%) | Fondos de iconos circulares, chips seleccionados, badges suaves |
| `secondary` | `#F59E0B` | Acento institucional, pill *ATENCIÓN CIUDADANA DIGITAL*, íconos destacados |
| `secondarySubtle` | `#FEF3C7` | Badges de trámites con arancel (texto `#92400E`) |
| `accentDanger` | `#DC2626` | Errores de validación, botón eliminar adjunto, alertas de devolución |
| `success` | `#16A34A` | Confirmación de registro, datos autocompletados por DNI, badge *Gratuito* |
| `successSubtle` | `#DCFCE7` | Fondo de badge *Gratuito* y avisos de éxito |
| `surfaceBg` | `#F8FAFC` | Fondo general (`scaffoldBackgroundColor`) |
| `surfaceCard` | `#FFFFFF` | Tarjetas (`Card`), inputs, contenedores de secciones |
| `surfaceSubtle` | `#F1F5F9` | Cajas informativas (requisitos, horario, resumen de expediente) |
| `border` | `#E2E8F0` | Bordes de 1px en cards, divisores e inputs inactivos |
| `textPrimary` | `#1E293B` | Títulos, labels, texto principal de alta legibilidad |
| `textSecondary` | `#64748B` | Subtítulos, textos de ayuda, fechas, metadatos |
| `darkSurface` | `#0F172A` | Degradados sobre fotografía institucional y barras oscuras |

> **Regla de colores dinámicos:** Si `GET /api/v1/config` devuelve `tema.color_primario`, `tema.color_secundario`, etc., aplicar esos colores al `ColorScheme` de Material 3 de forma reactiva. Los badges de estado en el seguimiento deben usar exactamente `estado.color` devuelto por el backend (ej. `#0284c7`, `#d97706`, `#15803d`, `#dc2626`).

---

### 2.2 Sistema Tipográfico Completo

Usar el paquete `google_fonts`:
- **Familia principal (UI / Lectura):** `Plus Jakarta Sans` — pesos `400 (Regular)`, `500 (Medium)`, `600 (SemiBold)`, `700 (Bold)`, `800 (ExtraBold)`.
- **Familia monoespaciada (Códigos oficiales):** `JetBrains Mono` — pesos `500 (Medium)` y `700 (Bold)` exclusivamente para `numero_expediente` (`EXP-2026-00002292`) y `codigo_seguimiento` (`A1B2C3D4E5F6`).

#### Escala Tipográfica Exacta (`TextTheme` en Material 3)

| Estilo `TextTheme` | Fuente | Tamaño (`sp`) | Peso | `height` | `letterSpacing` | Color | Uso en pantallas |
|---|---|---|---|---|---|---|---|
| `displaySmall` | Plus Jakarta Sans | `26` | `w800` | `1.18` | `-0.6` | `#0B4F8A` | Título Hero en Portada |
| `headlineMedium` | Plus Jakarta Sans | `22` | `w800` | `1.22` | `-0.4` | `#0B4F8A` | Encabezados de pantalla (*Presentar Trámite*, *¡Trámite Registrado!*) |
| `headlineSmall` | Plus Jakarta Sans | `19` | `w700` | `1.26` | `-0.3` | `#1E293B` | Títulos de sección (*Tipos de Documento Frecuentes*) |
| `titleLarge` | Plus Jakarta Sans | `17` | `w700` | `1.30` | `-0.2` | `#1E293B` | Encabezado de bloque numerado (`1. Identificación del Solicitante`) |
| `titleMedium` | Plus Jakarta Sans | `15` | `w700` | `1.35` | `-0.1` | `#1E293B` | Títulos de tarjetas de trámite y encabezados de tarjeta |
| `titleSmall` | Plus Jakarta Sans | `14` | `w600` | `1.35` | `0.0` | `#1E293B` | Labels de campos de formulario (`TextFormField` / `Dropdown`) |
| `bodyLarge` | Plus Jakarta Sans | `15` | `w400` | `1.50` | `0.0` | `#1E293B` | Párrafos introductorios y valores ingresados en inputs |
| `bodyMedium` | Plus Jakarta Sans | `14` | `w400` | `1.48` | `0.0` | `#475569` | Descripciones de tarjetas, observaciones y texto general |
| `bodySmall` | Plus Jakarta Sans | `12.5` | `w400` | `1.42` | `0.1` | `#64748B` | Textos de ayuda debajo de inputs, metadatos, peso de archivos |
| `labelLarge` | Plus Jakarta Sans | `14` | `w600` | `1.20` | `0.1` | `#FFFFFF` | Texto de botones principales y secundarios |
| `labelMedium` | Plus Jakarta Sans | `12` | `w700` | `1.20` | `0.3` | `#0B4F8A` | Badges de código (`FUT`, `OFICIO`), etiquetas de estado |
| `labelSmall` | Plus Jakarta Sans | `11` | `w700` | `1.15` | `0.6` | `#64748B` | Etiquetas uppercase (`NÚMERO DE EXPEDIENTE`, `OFICINA ACTUAL`) |
| `codeLarge` *(custom)* | JetBrains Mono | `20` | `w700` | `1.25` | `0.8` | `#0B4F8A` | Código de seguimiento y expediente en pantalla de Éxito y Cargo |
| `codeSmall` *(custom)* | JetBrains Mono | `13` | `w500` | `1.30` | `0.4` | `#334155` | Códigos en tarjetas de historial y detalle de consulta |

#### Código base sugerido para `AppTheme` (Dart)

```dart
ThemeData buildInstitutionalTheme({
  Color primary = const Color(0xFF0B4F8A),
  Color secondary = const Color(0xFFF59E0B),
  Color background = const Color(0xFFF8FAFC),
  Color textMain = const Color(0xFF1E293B),
}) {
  final baseText = GoogleFonts.plusJakartaSansTextTheme();
  return ThemeData(
    useMaterial3: true,
    scaffoldBackgroundColor: background,
    colorScheme: ColorScheme.fromSeed(
      seedColor: primary,
      primary: primary,
      secondary: secondary,
      error: const Color(0xFFDC2626),
      surface: Colors.white,
    ),
    textTheme: baseText.copyWith(
      displaySmall: GoogleFonts.plusJakartaSans(fontSize: 26, fontWeight: FontWeight.w800, height: 1.18, letterSpacing: -0.6, color: primary),
      headlineMedium: GoogleFonts.plusJakartaSans(fontSize: 22, fontWeight: FontWeight.w800, height: 1.22, letterSpacing: -0.4, color: primary),
      headlineSmall: GoogleFonts.plusJakartaSans(fontSize: 19, fontWeight: FontWeight.w700, height: 1.26, letterSpacing: -0.3, color: textMain),
      titleLarge: GoogleFonts.plusJakartaSans(fontSize: 17, fontWeight: FontWeight.w700, height: 1.30, letterSpacing: -0.2, color: textMain),
      titleMedium: GoogleFonts.plusJakartaSans(fontSize: 15, fontWeight: FontWeight.w700, height: 1.35, letterSpacing: -0.1, color: textMain),
      titleSmall: GoogleFonts.plusJakartaSans(fontSize: 14, fontWeight: FontWeight.w600, height: 1.35, color: textMain),
      bodyLarge: GoogleFonts.plusJakartaSans(fontSize: 15, fontWeight: FontWeight.w400, height: 1.50, color: textMain),
      bodyMedium: GoogleFonts.plusJakartaSans(fontSize: 14, fontWeight: FontWeight.w400, height: 1.48, color: const Color(0xFF475569)),
      bodySmall: GoogleFonts.plusJakartaSans(fontSize: 12.5, fontWeight: FontWeight.w400, height: 1.42, letterSpacing: 0.1, color: const Color(0xFF64748B)),
      labelLarge: GoogleFonts.plusJakartaSans(fontSize: 14, fontWeight: FontWeight.w600, height: 1.20, letterSpacing: 0.1),
      labelMedium: GoogleFonts.plusJakartaSans(fontSize: 12, fontWeight: FontWeight.w700, height: 1.20, letterSpacing: 0.3),
      labelSmall: GoogleFonts.plusJakartaSans(fontSize: 11, fontWeight: FontWeight.w700, height: 1.15, letterSpacing: 0.6, color: const Color(0xFF64748B)),
    ),
    cardTheme: CardThemeData(
      color: Colors.white,
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: const BorderSide(color: Color(0xFFE2E8F0)),
      ),
    ),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: Colors.white,
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
      border: OutlineInputBorder(borderRadius: BorderRadius.circular(10), borderSide: const BorderSide(color: Color(0xFFCBD5E1))),
      enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(10), borderSide: const BorderSide(color: Color(0xFFCBD5E1))),
      focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(10), borderSide: BorderSide(color: primary, width: 1.8)),
      errorBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(10), borderSide: const BorderSide(color: Color(0xFFDC2626))),
    ),
    elevatedButtonTheme: ElevatedButtonThemeData(
      style: ElevatedButton.styleFrom(
        backgroundColor: primary,
        foregroundColor: Colors.white,
        minimumSize: const Size(double.infinity, 50),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        elevation: 0,
      ),
    ),
  );
}
```

### 2.3 Espaciado, Radios y Componentes UI

- **Grid / Espaciado base:** múltiplos de `4px` (`xs: 4`, `sm: 8`, `md: 12`, `lg: 16`, `xl: 20`, `2xl: 24`, `3xl: 32`). Padding horizontal estándar de pantalla: `16px` en móvil, `24px` centrado (`maxWidth: 720px`) en tablet.
- **Radios de borde:** Inputs `10px`, Botones `12px`, Cards `16px`, Pills/Badges `20px`, BottomSheet superior `24px`.
- **Sombras:** Suaves (`BoxShadow(color: Color(0x0D0F172A), blurRadius: 12, offset: Offset(0, 4))`), evitando sombras pesadas.
- **Accesibilidad:** Altura mínima de botones e ítems táctiles `48dp`; contraste mínimo WCAG AA en todos los textos y badges; soporte a `textScaler` sin desbordamientos (`Flexible`/`Expanded`, nunca alturas fijas en textos).
- **Estados visuales obligatorios:** Skeleton loaders (shimmer) mientras cargan configuración y trámites; estados vacíos con ícono y acción; errores amigables con botón *Reintentar*; barra de progreso real al subir archivos grandes.

---

## 3. ARQUITECTURA FLUTTER Y DEPENDENCIAS

### Estructura de carpetas recomendada (Feature-First Clean Architecture)

```text
lib/
├── main.dart
├── core/
│   ├── config/api_config.dart          # Base URL y timeouts
│   ├── network/dio_client.dart         # Dio + interceptores + parseo de errores API
│   ├── theme/app_theme.dart            # Colores, Plus Jakarta Sans + JetBrains Mono
│   ├── storage/local_history_store.dart # Historial local de trámites del usuario
│   └── widgets/                        # StatusBadge, FileTile, LoadingSkeleton, EmptyState
└── features/
    ├── config/                         # Modelo PublicConfig + Provider
    ├── home/                           # Portada institucional + Frecuentes + "Ver más trámites"
    ├── tramites/                       # Catálogo completo (/tramites) con búsqueda en vivo
    ├── nuevo_tramite/                  # Formulario público + Autocompletado DNI + Upload archivos
    ├── exito_cargo/                    # Confirmación + QR nativo + Generación/Descarga PDF
    └── consulta/                       # Búsqueda de expediente + Timeline público + Historial local
```

### Dependencias recomendadas (`pubspec.yaml`)

- `dio: ^5.7.0` (peticiones REST, `FormData`, `MultipartFile`, progreso de subida `onSendProgress`)
- `flutter_riverpod: ^2.6.1` (gestión de estado reactiva y limpia)
- `go_router: ^14.6.0` (navegación declarativa con parámetros)
- `google_fonts: ^6.2.1` (`Plus Jakarta Sans` y `JetBrains Mono`)
- `cached_network_image: ^3.4.1` (logo institucional y foto de fachada `fachada_url`)
- `file_picker: ^8.1.4` (PDF, Word, Excel e imágenes)
- `image_picker: ^1.1.2` (tomar foto con cámara o galería directamente para documentos)
- `qr_flutter: ^4.1.0` (renderizado nativo de QR en cargo oficial)
- `pdf: ^3.11.1` y `printing: ^5.13.4` (generar, imprimir y compartir Cargo PDF oficial)
- `share_plus: ^10.1.2` (compartir código de seguimiento o PDF por WhatsApp/correo)
- `url_launcher: ^6.3.1` (abrir enlace web del cargo o portal)
- `shared_preferences: ^2.3.3` (guardar historial local de trámites del ciudadano en el dispositivo)

---

## 4. PANTALLAS Y EXPERIENCIA DE USUARIO (UX)

### Navegación Principal (`NavigationBar` Material 3 — 3 pestañas limpias)
1. **Inicio** (Portada institucional y trámites frecuentes)
2. **Nuevo Trámite** (Formulario de presentación)
3. **Seguimiento** (Consulta de expediente + Mis trámites guardados)

### Detalle de cada pantalla

1. **Splash / Arranque:**
   - Logo institucional centrado sobre fondo `#F8FAFC`, consulta `GET /api/v1/config` (timeout 6s) y carga `GET /api/v1/tramites?frecuentes=1&limit=6`. Si falla la red, usa caché local de configuración y permite reintentar.
2. **Inicio (Portada Pública):**
   - **AppBar:** Logo institucional + `IESTP ESPINAR` + subtítulo `Mesa de Partes Virtual`.
   - **Tarjeta Hero Institucional:**
     - Imagen superior (`aspectRatio: 16/10`) cargando `institucion.fachada_url` con degradado inferior oscuro (`Sede Principal • IESTP ESPINAR`).
     - Badge ámbar `ATENCIÓN CIUDADANA DIGITAL`, título y descripción breve.
     - Dos botones claros: **Presentar Nuevo Trámite** (primario) y **Consultar Expediente** (outlined).
   - **Tarjeta compacta de Horario de Recepción:** ícono reloj + `institucion.horario` + avisos de horario hábil y emisión inmediata de cargo QR.
   - **Sección "Tipos de Documento / Trámites Frecuentes":** muestra las **6 tarjetas** de `GET /api/v1/tramites?frecuentes=1&limit=6` (código, badge *Gratuito* o *S/ monto*, nombre, descripción, botón *Iniciar Trámite*).
   - **Botón debajo de las tarjetas frecuentes:** **`Ver más trámites →`** que navega a la pantalla de **Catálogo Completo**.
3. **Catálogo Completo de Trámites ("Ver más trámites"):**
   - Barra de búsqueda superior (filtra vía `GET /api/v1/tramites?q=...` o filtrado local instantáneo con `RefreshIndicator`).
   - Lista/grid con **todos** los tipos de trámite virtuales activos configurados por Superadmin. Al pulsar cualquiera, abre **Nuevo Trámite** con ese `tipo_tramite_id` preseleccionado.
4. **Presentar Nuevo Trámite (Formulario Ciudadano):**
   - Organizado en 4 tarjetas claras con encabezados numerados (`1`, `2`, `3`, `4`):
   - **Sección 1 — Identificación del Solicitante:**
     - Selector `Tipo de Persona` (`NATURAL` / `JURIDICA`). Al cambiar a `JURIDICA`, oculta `Nombres`/`Apellidos`, muestra `Razón Social` y selecciona `RUC` automáticamente.
     - Selector `Tipo Doc. de Identidad` (`DNI`, `CE`, `RUC`, `PASAPORTE`) y campo `Número de Documento` con botón lupa integrado y **autocompletado automático**:
       - Al completar **8 dígitos en DNI** o **11 en RUC** (debounce 250ms), invocar `POST /api/v1/solicitante/buscar`.
       - Si `data.found == true`: completar automáticamente `nombres`, `apellidos` (o `razon_social`), `correo`, `telefono`, `direccion`, mostrar aviso verde *"Datos completados automáticamente. Puedes verificarlos o actualizarlos"*.
       - Si el usuario edita el DNI y cambia a otro que no existe, **limpiar** los campos que habían sido autocompletados para evitar cruzar datos de otra persona.
     - Campos: `Nombres *`, `Apellidos *` (o `Razón Social *` en jurídica), `Correo Electrónico *`, `Teléfono / WhatsApp (Opcional)` (solo dígitos, 6–15), `Dirección Actual (Opcional)`.
   - **Sección 2 — Información del Documento y Petición:**
     - Selector `Tipo de Documento / Trámite *` poblado con `GET /api/v1/tramites`. Al seleccionar uno, mostrar la caja informativa azul/gris con `requisitos` y `costo_texto` (*Gratuito* o *S/ XX.XX*).
     - `Cantidad de Folios *` (numérico, mínimo 1, por defecto `1`).
     - `Asunto de la Solicitud *` (máx. 255 caracteres; ayuda: *"Indica el pedido específico: certificado de estudios, constancia, invitación, etc."*).
     - `Exposición de Motivos / Detalle` (multilínea opcional).
   - **Sección 3 — Documentos Digitales:**
     - **Documento Principal (Obligatorio):** Botón que abre un `ModalBottomSheet` con 3 acciones:
       1. *Tomar foto con cámara* (`image_picker` → JPG)
       2. *Seleccionar imagen de galería* (`image_picker` → JPG/PNG/WEBP)
       3. *Elegir documento (PDF, Word, Excel)* (`file_picker`)
     - Mostrar tarjeta visual del archivo elegido: miniatura si es imagen o ícono de color según extensión (`PDF` rojo, `DOC/DOCX` azul, `XLS/XLSX` verde, imagen celeste), nombre, badge de extensión, tamaño legible (`MB`/`KB`) y botón `Eliminar`.
     - **Archivos de Sustento o Anexos (Opcional, múltiples):** Permite añadir varios archivos progresivamente (cámara, galería o documentos), validando en cliente antes de subir que cada extensión esté en `uploads.allowed_extensions` (`pdf, doc, docx, xls, xlsx, jpg, jpeg, jfif, png, webp`) y pese `<= 25 MB`, evitando duplicados y permitiendo eliminar individualmente o limpiar todos.
   - **Sección 4 — Declaraciones y Envío:**
     - Dos checkboxes obligatorios con los textos de `config.avisos.declaracion_veracidad` y `config.avisos.tratamiento_datos`.
     - Botón principal **Enviar Trámite y Generar Cargo** (deshabilitado durante el envío, mostrando barra de progreso real de subida `0% → 100%`).
     - Si el backend responde `422`, mostrar cada error exactamente debajo del campo correspondiente (`errors[campo][0]`) y hacer scroll automático al primer error.
5. **Confirmación de Éxito y Cargo Digital:**
   - Ícono de éxito verde, tarjeta destacada con `numero_expediente` y `codigo_seguimiento` en `JetBrains Mono` con botones de **Copiar**.
   - Código **QR** renderizado nativamente con `QrImageView(data: enlaces.qr_contenido)`.
   - Botones de acción:
     - **Descargar / Compartir Cargo PDF** (construir PDF oficial con logo, datos del cargo y QR usando `pdf` + `printing`, o abrir `enlaces.cargo_html_url`).
     - **Ver Seguimiento en Línea** (navega al detalle del expediente).
     - **Nuevo Trámite**.
   - Guardar automáticamente en `SharedPreferences` (lista *Mis Trámites Recientes*: `numero_expediente`, `codigo_seguimiento`, `asunto`, `fecha_ingreso`) para que el ciudadano pueda consultarlos con un toque sin memorizar códigos.
6. **Consulta y Seguimiento:**
   - Formulario con `Número de Expediente` (ej. `EXP-2026-00002292`), `Código de Seguimiento` (ej. `A1B2C3D4E5F6`) y `Documento de Identidad (Opcional)` → llama a `POST /api/v1/consulta`.
   - Debajo, sección **Mis Trámites Recientes en este Dispositivo** (guardados localmente) que permite abrir cualquier expediente con un toque (`GET /api/v1/consulta/{codigo}`).
7. **Detalle y Línea de Tiempo (Trazabilidad):**
   - Tarjeta resumen con `numero_expediente`, `codigo_seguimiento`, **Badge de Estado** pintado con `estado.color`, `Oficina Actual`, `Tipo de Documento`, `Fecha de Ingreso`, `Asunto`, y caja verde destacada si `observacion_publica` no está vacía.
   - Botón **Ver / Compartir Cargo**.
   - **Línea de Tiempo Vertical** con conector de puntos coloreados por estado (`movimientos`), mostrando en cada paso: estado, fecha/hora, ruta de oficina (`origen → destino`) y observación pública. Soportar `RefreshIndicator` (pull-to-refresh).

---

## 5. CONTRATO COMPLETO DE LA API PÚBLICA

- **Base URL Producción:** `https://mesadepartes.iestpespinar.edu.pe/api/v1`
- **Headers recomendados en todas las peticiones:**
  ```http
  Accept: application/json
  X-Client-Platform: flutter
  ```
- **Formato estándar de respuesta exitosa:**
  ```json
  {
    "success": true,
    "message": "Mensaje descriptivo",
    "data": { ... },
    "meta": { ... }
  }
  ```
- **Formato estándar de error:**
  ```json
  {
    "success": false,
    "code": "VALIDATION_ERROR | NOT_FOUND | DOCUMENT_MISMATCH | RATE_LIMIT_EXCEEDED | UPLOAD_OR_BUSINESS_ERROR | METHOD_NOT_ALLOWED | INTERNAL_SERVER_ERROR",
    "message": "Mensaje claro para mostrar al usuario",
    "errors": {
      "campo": ["Detalle del error"]
    }
  }
  ```

---

### Endpoint 1 — Estado del servicio
- `GET /api/v1/health`
- **Respuesta `200 OK`:**
  ```json
  {
    "success": true,
    "message": "API pública operativa.",
    "data": {
      "status": "ok",
      "service": "Mesa de Partes Virtual - API Pública",
      "version": "1.0.0",
      "scope": "public_only",
      "timezone": "America/Lima",
      "timestamp": "2026-12-15T17:10:00-05:00"
    }
  }
  ```

---

### Endpoint 2 — Configuración institucional, colores y reglas de subida
- `GET /api/v1/config`
- **Respuesta `200 OK`:**
  ```json
  {
    "success": true,
    "message": "Configuración pública obtenida correctamente.",
    "data": {
      "institucion": {
        "nombre": "INSTITUTO DE EDUCACIÓN SUPERIOR TECNOLÓGICO PÚBLICO ESPINAR",
        "sigla": "IESTP ESPINAR",
        "ruc": "20490000001",
        "direccion": "Av. San Martín S/N, Espinar, Cusco, Perú",
        "telefono": "(084) 301234",
        "correo": "mesadepartes@iestpespinar.edu.pe",
        "web": "https://iestpespinar.edu.pe",
        "horario": "Lunes a Viernes de 08:00 a.m. a 04:30 p.m.",
        "logo_url": "https://mesadepartes.iestpespinar.edu.pe/uploads/config/logo_1789673720.png",
        "favicon_url": "https://mesadepartes.iestpespinar.edu.pe/uploads/config/favicon_1789673720.png",
        "fachada_url": "https://mesadepartes.iestpespinar.edu.pe/uploads/config/iestp-espinar.jpg"
      },
      "tema": {
        "color_primario": "#0B4F8A",
        "color_secundario": "#F59E0B",
        "color_acento": "#DC2626",
        "color_texto": "#1E293B",
        "color_fondo": "#F8FAFC",
        "color_encabezado": "#FFFFFF"
      },
      "uploads": {
        "max_file_size_mb": 25,
        "allowed_extensions": ["pdf", "doc", "docx", "xls", "xlsx", "jpg", "jpeg", "png", "jfif", "webp"],
        "accept_mime_types": [
          "application/pdf",
          "application/msword",
          "application/vnd.openxmlformats-officedocument.wordprocessingml.document",
          "application/vnd.ms-excel",
          "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
          "image/jpeg",
          "image/png",
          "image/webp"
        ]
      },
      "catalogos": {
        "tipos_persona": [
          {"codigo": "NATURAL", "nombre": "Persona Natural (Ciudadano / Estudiante / Egresado)"},
          {"codigo": "JURIDICA", "nombre": "Persona Jurídica (Empresa / Entidad)"}
        ],
        "tipos_documento_identidad": [
          {"codigo": "DNI", "nombre": "DNI", "max_length": 8, "exact_length": 8, "solo_numeros": true},
          {"codigo": "CE", "nombre": "Carné de Extranjería", "max_length": 12, "exact_length": null, "solo_numeros": false},
          {"codigo": "RUC", "nombre": "RUC", "max_length": 11, "exact_length": 11, "solo_numeros": true},
          {"codigo": "PASAPORTE", "nombre": "Pasaporte", "max_length": 20, "exact_length": null, "solo_numeros": false}
        ]
      },
      "avisos": {
        "horario_habil": "...",
        "cargo_qr": "...",
        "declaracion_veracidad": "...",
        "tratamiento_datos": "..."
      }
    }
  }
  ```

---

### Endpoint 3 — Listar Tipos de Trámite / Documento (sincronizado con Superadmin)
- `GET /api/v1/tramites`
- **Query params opcionales:**
  - `frecuentes=1` y `limit=6` → devuelve los 6 frecuentes para la pantalla de Inicio.
  - `q=oficio` → filtra por código, nombre o descripción.
  - Sin parámetros → devuelve **todos** los tipos de trámite virtuales activos (`activo=1 AND permite_virtual=1`).
- **Respuesta `200 OK`:**
  ```json
  {
    "success": true,
    "message": "Catálogo de trámites virtuales activos.",
    "data": [
      {
        "id": 10,
        "codigo": "FUT",
        "nombre": "FUT (Formato Único de Trámite)",
        "descripcion": "Formato oficial para solicitudes académicas y administrativas...",
        "requisitos": "Adjunta el FUT debidamente llenado y firmado...",
        "instrucciones": "",
        "requiere_pago": false,
        "monto": 0,
        "costo_texto": "Gratuito",
        "oficina_sugerida": {
          "nombre": "Mesa de Partes",
          "sigla": "MP"
        }
      }
    ],
    "meta": {
      "total": 6,
      "solo_frecuentes": true
    }
  }
  ```

### Endpoint 4 — Detalle de un Tipo de Trámite
- `GET /api/v1/tramites/{id}`
- Devuelve `200 OK` con el objeto del trámite o `404 NOT_FOUND` si está inactivo o no habilitado para vía virtual.

---

### Endpoint 5 — Autocompletado de Solicitante por DNI / RUC / CE / Pasaporte
- `POST /api/v1/solicitante/buscar` (`Content-Type: application/json`)
- **Límite:** 30 peticiones/minuto por IP.
- **Request JSON:**
  ```json
  {
    "tipo_documento": "DNI",
    "numero_documento": "70123456"
  }
  ```
- **Respuesta `200 OK` (encontrado):**
  ```json
  {
    "success": true,
    "message": "Datos del solicitante encontrados.",
    "data": {
      "found": true,
      "solicitante": {
        "tipo_persona": "NATURAL",
        "tipo_documento": "DNI",
        "numero_documento": "70123456",
        "nombres": "JUAN CARLOS",
        "apellidos": "PEREZ QUISPE",
        "razon_social": "",
        "correo": "juan@gmail.com",
        "telefono": "984123456",
        "direccion": "Av. Espinar 123"
      }
    }
  }
  ```
- **Respuesta `200 OK` (no encontrado):** `data: { "found": false, "solicitante": null }`.
- **Respuesta `422`:** formato inválido (ej. DNI distinto de 8 dígitos).

---

### Endpoint 6 — Registrar Nuevo Trámite Virtual (`multipart/form-data`)
- `POST /api/v1/expedientes` (`Content-Type: multipart/form-data`)
- **Límite:** 15 peticiones/minuto por IP.
- **Campos de formulario (`FormData`):**

| Campo | Tipo | Obligatorio | Reglas |
|---|---|---|---|
| `tipo_persona` | string | Sí | `NATURAL` o `JURIDICA` |
| `tipo_documento` | string | Sí | `DNI`, `CE`, `RUC`, `PASAPORTE` |
| `numero_documento` | string | Sí | DNI: 8 dígitos; RUC: 11 dígitos; otros: máx. 20 |
| `nombres` | string | Sí en `NATURAL` | Máx. 100 (si `JURIDICA` y va vacío, el servidor asigna `Representante`) |
| `apellidos` | string | Sí en `NATURAL` | Máx. 100 |
| `razon_social` | string | Sí en `JURIDICA` | Máx. 150 |
| `correo` | string | Sí | Email válido, máx. 120 |
| `telefono` | string | No | Solo dígitos, 6 a 15 caracteres |
| `direccion` | string | No | Texto libre |
| `tipo_tramite_id` | int | Sí | ID activo de `GET /api/v1/tramites` |
| `asunto` | string | Sí | Máx. 255 |
| `descripcion` | string | No | Detalle / exposición de motivos |
| `folios` | int | Sí | Entero `>= 1` |
| `declaracion_veracidad` | bool/string | Sí | `"1"` o `"true"` |
| `tratamiento_datos` | bool/string | Sí | `"1"` o `"true"` |
| `archivo_principal` | file | **Sí** | `pdf, doc, docx, xls, xlsx, jpg, jpeg, jfif, png, webp` (máx. 25 MB) |
| `anexos[]` | file[] | No | Múltiples archivos opcionales con los mismos formatos (máx. 25 MB c/u) |

- **Ejemplo de envío en Flutter con `Dio`:**
  ```dart
  final formData = FormData.fromMap({
    'tipo_persona': tipoPersona,
    'tipo_documento': tipoDocumento,
    'numero_documento': numeroDocumento,
    'nombres': nombres,
    'apellidos': apellidos,
    'razon_social': razonSocial,
    'correo': correo,
    'telefono': telefono,
    'direccion': direccion,
    'tipo_tramite_id': tipoTramiteId.toString(),
    'asunto': asunto,
    'descripcion': descripcion,
    'folios': folios.toString(),
    'declaracion_veracidad': '1',
    'tratamiento_datos': '1',
    'archivo_principal': await MultipartFile.fromFile(
      principalFile.path,
      filename: principalFile.name,
    ),
    if (anexos.isNotEmpty)
      'anexos[]': [
        for (final a in anexos)
          await MultipartFile.fromFile(a.path, filename: a.name),
      ],
  });

  final response = await dio.post(
    '/expedientes',
    data: formData,
    onSendProgress: (sent, total) {
      if (total > 0) onProgress(sent / total);
    },
  );
  ```

- **Respuesta `201 Created`:**
  ```json
  {
    "success": true,
    "message": "¡Trámite registrado exitosamente!",
    "data": {
      "numero_expediente": "EXP-2026-00002293",
      "codigo_seguimiento": "9F4A2B7C1E8D",
      "fecha_ingreso": "2026-12-15 17:15:00",
      "fecha_ingreso_legible": "15/12/2026 17:15",
      "modalidad": "Virtual (App Móvil)",
      "tipo_tramite": {"id": 10, "codigo": "FUT", "nombre": "FUT (Formato Único de Trámite)"},
      "asunto": "Solicito emisión de constancia de estudios",
      "folios": 2,
      "estado": {"codigo": "RECIBIDO", "nombre": "Recibido", "color": "#0284c7"},
      "oficina_actual": {"nombre": "Mesa de Partes", "sigla": "MP"},
      "documentos_adjuntos": [
        {"nombre_original": "fut_firmado.jpg", "extension": "jpg", "tamano_bytes": 421500, "es_principal": true}
      ],
      "correo_notificado": true,
      "enlaces": {
        "cargo_html_url": "https://mesadepartes.iestpespinar.edu.pe/tramite/cargo/9F4A2B7C1E8D",
        "cargo_api_url": "https://mesadepartes.iestpespinar.edu.pe/api/v1/expedientes/9F4A2B7C1E8D/cargo",
        "consulta_web_url": "https://mesadepartes.iestpespinar.edu.pe/consulta/9F4A2B7C1E8D",
        "consulta_api_url": "https://mesadepartes.iestpespinar.edu.pe/api/v1/consulta/9F4A2B7C1E8D",
        "qr_contenido": "https://mesadepartes.iestpespinar.edu.pe/consulta?codigo=9F4A2B7C1E8D"
      }
    }
  }
  ```

---

### Endpoint 7 — Datos del Cargo Oficial (para PDF/QR nativo en Flutter)
- `GET /api/v1/expedientes/{codigo}/cargo`
- `{codigo}` puede ser `codigo_seguimiento` o `numero_expediente`.
- **Respuesta `200 OK`:**
  ```json
  {
    "success": true,
    "message": "Datos del cargo de recepción obtenidos correctamente.",
    "data": {
      "institucion": {
        "nombre": "INSTITUTO DE EDUCACIÓN SUPERIOR TECNOLÓGICO PÚBLICO ESPINAR",
        "sigla": "IESTP ESPINAR",
        "ruc": "20490000001",
        "direccion": "Av. San Martín S/N, Espinar, Cusco, Perú",
        "logo_url": "https://mesadepartes.iestpespinar.edu.pe/uploads/config/logo_1789673720.png"
      },
      "expediente": {
        "numero_expediente": "EXP-2026-00002293",
        "codigo_seguimiento": "9F4A2B7C1E8D",
        "fecha_ingreso": "2026-12-15 17:15:00",
        "fecha_ingreso_legible": "15/12/2026 17:15",
        "modalidad": "Mesa Virtual (Online)",
        "tipo_documento_tramite": "FUT (Formato Único de Trámite)",
        "asunto": "Solicito emisión de constancia de estudios",
        "descripcion": "",
        "folios": 2
      },
      "solicitante": {
        "tipo_persona": "NATURAL",
        "tipo_documento": "DNI",
        "numero_documento": "70123456",
        "nombre_completo": "JUAN CARLOS PEREZ QUISPE"
      },
      "enlaces": {
        "qr_contenido": "https://mesadepartes.iestpespinar.edu.pe/consulta?codigo=9F4A2B7C1E8D",
        "cargo_html_url": "https://mesadepartes.iestpespinar.edu.pe/tramite/cargo/9F4A2B7C1E8D",
        "consulta_web_url": "https://mesadepartes.iestpespinar.edu.pe/consulta/9F4A2B7C1E8D"
      }
    }
  }
  ```

---

### Endpoint 8 — Consultar Expediente (búsqueda por formulario)
- `POST /api/v1/consulta` (`Content-Type: application/json`)
- **Request JSON** (al menos uno de `numero_expediente` o `codigo_seguimiento`; `numero_documento` opcional):
  ```json
  {
    "numero_expediente": "EXP-2026-00002293",
    "codigo_seguimiento": "9F4A2B7C1E8D",
    "numero_documento": "70123456"
  }
  ```
- **Respuestas:** `200 OK` (mismo formato que Endpoint 9), `403 DOCUMENT_MISMATCH`, `404 NOT_FOUND`, `422 VALIDATION_ERROR`.

---

### Endpoint 9 — Detalle y Trazabilidad Pública de Expediente
- `GET /api/v1/consulta/{codigo}` (query opcional: `?documento=70123456`)
- **Respuesta `200 OK`:**
  ```json
  {
    "success": true,
    "message": "Detalle de seguimiento del expediente.",
    "data": {
      "expediente": {
        "numero_expediente": "EXP-2026-00002293",
        "codigo_seguimiento": "9F4A2B7C1E8D",
        "tipo_documento_tramite": "FUT (Formato Único de Trámite)",
        "asunto": "Solicito emisión de constancia de estudios",
        "folios": 2,
        "modalidad": "Virtual",
        "fecha_ingreso": "2026-12-15 17:15:00",
        "fecha_ingreso_legible": "15/12/2026 17:15",
        "ultima_actualizacion": "2026-12-15 17:20:00",
        "ultima_actualizacion_legible": "15/12/2026 17:20",
        "estado": {
          "codigo": "DERIVADO",
          "nombre": "Derivado",
          "color": "#d97706",
          "icono": "bi-arrow-right-circle"
        },
        "oficina_actual": {
          "nombre": "Secretaría Académica",
          "sigla": "SEC-ACAD"
        },
        "observacion_publica": "",
        "enlaces": {
          "cargo_html_url": "https://mesadepartes.iestpespinar.edu.pe/tramite/cargo/9F4A2B7C1E8D",
          "cargo_api_url": "https://mesadepartes.iestpespinar.edu.pe/api/v1/expedientes/9F4A2B7C1E8D/cargo",
          "consulta_web_url": "https://mesadepartes.iestpespinar.edu.pe/consulta/9F4A2B7C1E8D"
        }
      },
      "movimientos": [
        {
          "tipo_movimiento": "REGISTRO",
          "estado": {"nombre": "Recibido", "color": "#0284c7"},
          "oficina_origen": null,
          "oficina_destino": {"sigla": "MP", "nombre": "Mesa de Partes"},
          "observacion": "Trámite ingresado virtualmente por el ciudadano a través de la aplicación móvil institucional.",
          "fecha": "2026-12-15 17:15:00",
          "fecha_legible": "15/12/2026 17:15"
        }
      ]
    }
  }
  ```

---

## 6. REGLAS DE CALIDAD Y CHECKLIST DE VERIFICACIÓN

1. **Permisos móviles correctamente declarados:**
   - Android (`AndroidManifest.xml`): `INTERNET`, `CAMERA`, `READ_MEDIA_IMAGES` (API 33+) y `READ_EXTERNAL_STORAGE` (maxSdkVersion 32).
   - iOS (`Info.plist`): `NSCameraUsageDescription` y `NSPhotoLibraryUsageDescription` en español claro explicando que son para adjuntar documentos al trámite.
2. **Manejo robusto de errores de red:** Distinguir sin conexión, timeout (`connectTimeout: 15s`, `receiveTimeout: 60s`, `sendTimeout: 90s` para archivos grandes), `422` (errores por campo), `429` (límite temporal) y `500`, mostrando mensajes claros en español y jamás pantallas rojas ni excepciones sin capturar.
3. **Validación sincronizada con el backend:**
   - DNI exactamente 8 dígitos numéricos; RUC exactamente 11 dígitos numéricos.
   - Teléfono opcional (si se ingresa, solo dígitos de 6 a 15).
   - Archivos aceptados: `pdf, doc, docx, xls, xlsx, jpg, jpeg, jfif, png, webp`, máximo `25 MB` cada uno.
4. **Verificación obligatoria antes de entregar la app:**
   - `flutter analyze` con 0 errores.
   - Probar en dispositivo/emulador: carga de `/config`, vista de 6 frecuentes + **Ver más trámites**, autocompletado de DNI existente e inexistente, subida de foto de cámara (`JPG`) + anexo (`PDF`), visualización del QR y PDF del cargo, consulta de expediente recién creado y refresco de línea de tiempo.
