# NAVICAMPUS

Sistema de navegación y monitoreo inteligente basado en **ESP32**, **balizas WiFi**, **ESP32 móvil con audio**, **PHP** y **MySQL**.

## Descripción

NAVICAMPUS es una solución que permite:

- detectar la baliza WiFi más cercana mediante una **ESP32 móvil**
- identificar la baliza por su **BSSID / MAC AP**
- reproducir un audio local asociado a cada baliza mediante **DFPlayer Mini**
- enviar eventos de navegación y alertas SOS al sistema web
- registrar usuarios, balizas, zonas, trayectos y eventos
- visualizar la ubicación lógica de un usuario dentro de un mapa de zona

La arquitectura general del sistema funciona así:

**ESP32 móvil → ESP32 baliza (relay) → servidor PHP/MySQL → dashboard web**. 

---

## Características principales

### Plataforma web
- Dashboard principal
- Módulo de usuarios
- Módulo de balizas
- Módulo de zonas
- Módulo de reportes
- Visualización de trayectos
- Login y control de acceso
- Alertas SOS visibles en pantalla
- Actualización automática de estados

### Baliza ESP32
- Modo **AP + STA**
- Red WiFi local con SSID común `NAVI_BALIZA`
- Identificación por **MAC AP**
- Servidor HTTP local
- Relay de eventos al servidor principal
- Heartbeat de baliza hacia el sistema 

### ESP32 móvil
- Escaneo de balizas con el mismo SSID
- Conexión a baliza por mejor RSSI
- Identificación de baliza por **BSSID**
- Reproducción de audio desde microSD
- Botón de repetición
- Botón SOS
- Envío de heartbeat y eventos al sistema
- Reconexión automática entre balizas 

---

## Tecnologías utilizadas

### Software
- PHP
- MySQL
- HTML5
- CSS3
- JavaScript
- Arduino IDE

### Hardware
- ESP32
- DFPlayer Mini
- microSD
- bocina
- botones físicos
- batería 3.7 V
- módulo de carga
- red WiFi

---
Arquitectura del sistema
1. Baliza ESP32

Cada baliza:

crea un AP con SSID común NAVI_BALIZA
se conecta por STA a una red principal
recibe POST desde la ESP32 móvil
reenvía esos datos al servidor PHP
2. ESP32 móvil

La unidad móvil:

busca balizas disponibles
selecciona una según RSSI
obtiene el BSSID
compara ese BSSID con una tabla local
reproduce el audio correspondiente
manda heartbeat o SOS a la baliza relay
3. Sistema web

El servidor:

recibe heartbeats de balizas
recibe actividad de usuarios
actualiza estados
inserta eventos y alertas
muestra datos en el dashboard
Base de datos

El sistema usa una base de datos relacional en MySQL.

Tablas principales
usuarios
balizas
zonas
balizas_zona
actividad_usuarios
eventos
alertas_sos
Datos gestionados
usuarios y estado actual
baliza actual y zona actual
tiempos en baliza
repeticiones de mensaje
alertas SOS
historial de actividad
pines de balizas sobre imágenes de zonas
Funcionamiento general
Flujo normal
La baliza ESP32 crea la red NAVI_BALIZA
La ESP32 móvil detecta la baliza
La móvil identifica la baliza por MAC AP / BSSID
Reproduce el audio asociado
Envía heartbeat a la baliza
La baliza reenvía el evento al servidor
El sistema actualiza estado y ubicación del usuario
Flujo SOS
El usuario presiona el botón SOS
La ESP32 móvil reproduce el audio de alarma
La ESP32 móvil envía el evento SOS a la baliza
La baliza reenvía la alerta al sistema
El sistema registra la alerta en alertas_sos
La plataforma web muestra la alerta
Configuración de la baliza ESP32

En el firmware de la baliza debes configurar:

const char* WIFI_STA_SSID = "TU_RED_WIFI";
const char* WIFI_STA_PASS = "TU_PASSWORD";
const char* AP_SSID = "NAVI_BALIZA";
const char* AP_PASS = "12345678";
String id_dispositivo_baliza = "BAL-001";

También debes configurar las rutas del servidor principal:

const char* SERVIDOR_BALIZA_HEARTBEAT  = "http://TU_IP/navicampus/baliza_heartbeat.php";
const char* SERVIDOR_USUARIO_HEARTBEAT = "http://TU_IP/navicampus/usuario_heartbeat.php";

La baliza usa:

AP local con IP 192.168.10.1
endpoint local /usuario
relay HTTP al servidor principal
Configuración de la ESP32 móvil

En el firmware de la móvil debes configurar:

const char* SSID_BALIZA = "NAVI_BALIZA";
const char* PASSWORD_BALIZA = "12345678";
const char* SERVIDOR_LOCAL_BALIZA = "http://192.168.10.1/usuario";
String id_dispositivo_usuario = "ESP32-USER-001";

Además debes registrar las balizas conocidas por BSSID:

BalizaAudio balizas[] = {
  {"C4:4F:33:0D:F1:32", 1, "Baliza 1"},
  {"AA:BB:CC:11:22:33", 2, "Baliza 2"}
};

Donde:

primer campo = MAC AP / BSSID
segundo campo = número de audio
tercer campo = nombre descriptivo

La ESP32 móvil utiliza:

GPIO25 para botón repetir
GPIO27 para botón SOS
GPIO16 y GPIO17 para DFPlayer Mini
Audios

Los audios deben estar en la microSD de la ESP32 móvil con nombres numéricos, por ejemplo:

0001.mp3
0002.mp3
0003.mp3

Ejemplo de uso:

0001.mp3 → audio de baliza 1
0002.mp3 → audio de baliza 2
0003.mp3 → alarma SOS
Conexiones del dispositivo móvil
DFPlayer Mini
GPIO17 ESP32 → RX DFPlayer
GPIO16 ESP32 ← TX DFPlayer
VCC DFPlayer → alimentación
GND DFPlayer → GND común
bocina → SPK_1 y SPK_2
Botones
botón repetir → GPIO25 a GND
botón SOS → GPIO27 a GND
Instalación del sistema web
Requisitos
PHP 8 o compatible
MySQL / MariaDB
servidor local tipo XAMPP, Laragon o Apache/PHP
navegador web
Pasos
Clonar o copiar el proyecto en el servidor local
Crear la base de datos
Importar el script SQL
Configurar conexionBD.php
Colocar imágenes en:
img/usuarios/
img/zonas/
Acceder al sistema desde el navegador
Ejecución
Plataforma web

Abrir en navegador:

http://localhost/navicampus/
Firmware ESP32

Abrir en Arduino IDE:

firmware de baliza
firmware de móvil

Seleccionar:

placa ESP32 correcta
puerto correcto
cargar el programa
Módulos disponibles
inicio.php

Dashboard principal con métricas generales.

usuarios.php

Lista de usuarios reales, estado, situación y último acceso.

balizas.php

Administración y consulta de balizas.

zonas.php

Administración de zonas con imagen y pines de balizas.

reportes.php

Consulta de eventos generados por el sistema.

verusuario.php

Vista detallada del usuario, trayectos y mapa dinámico según zona/baliza actual.

Lógica de estados
Usuarios

Si el usuario deja de reportar heartbeat:

cambia a Inactivo
la situación pasa a Fuera de la escuela
Balizas

Si una baliza deja de reportar:

cambia a Fuera de línea
Pruebas realizadas
conexión de baliza en modo AP + STA
relay HTTP desde baliza al servidor
detección de baliza por BSSID
reproducción de audio por baliza
funcionamiento de botón repetir
funcionamiento de botón SOS
inserción de alertas SOS en base de datos
actualización automática de estados
visualización del usuario sobre mapa de zona
Problemas conocidos
el roaming entre balizas en ESP32 no es tan fino como en un celular
el alcance WiFi no puede limitarse exactamente a una distancia fija
el RSSI fluctúa según el entorno
la detección de cercanía requiere calibración real en campo
Mejoras futuras
mejora de roaming entre balizas
filtros avanzados por RSSI
administración de audios desde servidor
mapas más dinámicos
panel de trayectos históricos
exportación de reportes
dashboard en tiempo real con AJAX o WebSocket
## Estructura del proyecto

```bash
NAVICAMPUS/
│
├── inicio.php
├── usuarios.php
├── balizas.php
├── zonas.php
├── reportes.php
├── trayectos.php
│
├── verusuario.php
├── editarusuario.php
├── eliminarusuario.php
├── agregarusuario.php
│
├── verbaliza.php
├── editarbaliza.php
├── eliminarbaliza.php
├── agregarbaliza.php
│
├── verzona.php
├── editarzona.php
├── eliminarzona.php
├── agregarzona.php
│
├── login.php
├── logout.php
├── verificar_sesion.php
├── conexionBD.php
│
├── usuario_heartbeat.php
├── baliza_heartbeat.php
│
├── img/
│   ├── usuarios/
│   └── zonas/
│
├── arduino/
├── esp32_baliza/
└── esp32_movil/


Autores

Héctor Daniel Rojas García
Erik Valanzuela Camacho
Angel David Mendoza Gonzales

Proyecto académico / técnico: NAVICAMPUS
