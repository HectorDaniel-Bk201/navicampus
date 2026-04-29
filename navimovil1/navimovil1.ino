#include <WiFi.h>
#include <HTTPClient.h>
#include <HardwareSerial.h>
#include <DFRobotDFPlayerMini.h>

const char* SSID_BALIZA = "NAVI_BALIZA";
const char* PASSWORD_BALIZA = "12345678";
const char* SERVIDOR_LOCAL_BALIZA = "http://192.168.10.1/usuario";

String id_dispositivo_usuario = "ESP32-USER-001";

const int PIN_BOTON_REPETIR = 25;
const int PIN_BOTON_SOS     = 27;

// Más permisivo para conectar
const int RSSI_MINIMO_BALIZA = -90;

// Si cae esta cantidad respecto al valor inicial, desconecta
const int CAIDA_RSSI_PARA_DESCONECTAR = 10;

// Si la señal actual baja de este valor absoluto, desconecta
const int RSSI_ABSOLUTO_DESCONECTAR = -90;

const unsigned long intervaloChequeoRSSI = 300;

HardwareSerial miSerial(2);
DFRobotDFPlayerMini dfplayer;

struct BalizaAudio {
  const char* bssid;
  int audio;
  const char* nombre;
};

BalizaAudio balizas[] = {
  {"C4:4F:33:0D:F1:32", 1, "Baliza 1"},
  {"AA:BB:CC:11:22:33", 2, "Baliza 2"}
};

const int totalBalizas = sizeof(balizas) / sizeof(balizas[0]);
const int AUDIO_ALARMA_SOS = 3;

String bssidActual = "";
String bssidAnterior = "";

String ultimaBSSIDBuena = "";
int ultimoCanalBueno = 0;

int ultimoAudioBaliza = 0;
String ultimoNombreBaliza = "";

int rssiConexionInicial = -100;
unsigned long ultimoChequeoRSSI = 0;

unsigned long ultimoEnvioHeartbeat = 0;
const unsigned long intervaloHeartbeat = 8000;

unsigned long tiempoConexionBaliza = 0;
unsigned long ultimoIntentoReconectar = 0;
const unsigned long intervaloReconectar = 1200;

bool ultimaLecturaRepetir = HIGH;
bool estadoEstableRepetir = HIGH;
unsigned long ultimoCambioRepetir = 0;

bool ultimaLecturaSOS = HIGH;
bool estadoEstableSOS = HIGH;
unsigned long ultimoCambioSOS = 0;

const unsigned long debounceDelay = 50;

int repeticionesPendientes = 0;

void reproducirAudio(int numeroAudio) {
  if (numeroAudio > 0) {
    Serial.print("Reproduciendo audio: ");
    Serial.println(numeroAudio);
    dfplayer.play(numeroAudio);
    delay(500);
  }
}

int buscarAudioPorBSSID(String bssid) {
  bssid.toUpperCase();

  for (int i = 0; i < totalBalizas; i++) {
    String bssidLista = String(balizas[i].bssid);
    bssidLista.toUpperCase();

    if (bssid == bssidLista) {
      ultimoNombreBaliza = balizas[i].nombre;
      return balizas[i].audio;
    }
  }

  ultimoNombreBaliza = "Baliza desconocida";
  return 0;
}

bool convertirBSSIDaBytes(String bssidTexto, uint8_t* bssidBytes) {
  int valores[6];
  if (sscanf(bssidTexto.c_str(), "%x:%x:%x:%x:%x:%x",
             &valores[0], &valores[1], &valores[2],
             &valores[3], &valores[4], &valores[5]) != 6) {
    return false;
  }

  for (int i = 0; i < 6; i++) {
    bssidBytes[i] = (uint8_t)valores[i];
  }

  return true;
}

bool reconectarUltimaBaliza() {
  if (ultimaBSSIDBuena == "" || ultimoCanalBueno <= 0) {
    return false;
  }

  Serial.println("Intentando reconectar a la ultima baliza conocida...");
  Serial.print("BSSID: ");
  Serial.println(ultimaBSSIDBuena);
  Serial.print("Canal: ");
  Serial.println(ultimoCanalBueno);

  uint8_t bssidBytes[6];
  if (!convertirBSSIDaBytes(ultimaBSSIDBuena, bssidBytes)) {
    Serial.println("No se pudo convertir la BSSID guardada");
    return false;
  }

  WiFi.disconnect(true, true);
  delay(150);

  WiFi.begin(SSID_BALIZA, PASSWORD_BALIZA, ultimoCanalBueno, bssidBytes, true);

  unsigned long inicio = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - inicio < 2000) {
    delay(100);
    Serial.print(".");
  }
  Serial.println();

  if (WiFi.status() == WL_CONNECTED) {
    tiempoConexionBaliza = millis();
    bssidActual = WiFi.BSSIDstr();
    rssiConexionInicial = WiFi.RSSI();

    Serial.println("Reconectado a la ultima baliza");
    Serial.print("BSSID conectado: ");
    Serial.println(bssidActual);
    Serial.print("RSSI inicial de reconexion: ");
    Serial.println(rssiConexionInicial);
    return true;
  }

  Serial.println("No se pudo reconectar a la ultima baliza");
  return false;
}

bool conectarAMejorBaliza() {
  if (reconectarUltimaBaliza()) {
    return true;
  }

  Serial.println("Escaneando balizas disponibles...");
  WiFi.disconnect(true, true);
  delay(200);

  int n = WiFi.scanNetworks(false, true, false, 100, 0);
  if (n <= 0) {
    Serial.println("No se encontraron redes");
    return false;
  }

  int mejorIndice = -1;
  int mejorRSSI = -9999;

  for (int i = 0; i < n; i++) {
    String ssid = WiFi.SSID(i);
    int rssi = WiFi.RSSI(i);

    if (ssid == SSID_BALIZA) {
      Serial.print("Baliza encontrada -> BSSID: ");
      Serial.print(WiFi.BSSIDstr(i));
      Serial.print(" | RSSI: ");
      Serial.println(rssi);

      if (rssi >= RSSI_MINIMO_BALIZA && rssi > mejorRSSI) {
        mejorRSSI = rssi;
        mejorIndice = i;
      }
    }
  }

  if (mejorIndice == -1) {
    Serial.println("No se encontro ninguna baliza dentro del RSSI permitido");
    return false;
  }

  String bssidSeleccionada = WiFi.BSSIDstr(mejorIndice);
  int canal = WiFi.channel(mejorIndice);

  Serial.println("Conectando a mejor baliza...");
  Serial.print("BSSID seleccionada: ");
  Serial.println(bssidSeleccionada);
  Serial.print("Canal: ");
  Serial.println(canal);
  Serial.print("RSSI seleccionado: ");
  Serial.println(mejorRSSI);

  const uint8_t* bssid = WiFi.BSSID(mejorIndice);
  WiFi.begin(SSID_BALIZA, PASSWORD_BALIZA, canal, bssid, true);

  unsigned long inicio = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - inicio < 3000) {
    delay(100);
    Serial.print(".");
  }
  Serial.println();

  if (WiFi.status() == WL_CONNECTED) {
    tiempoConexionBaliza = millis();
    bssidActual = WiFi.BSSIDstr();
    ultimaBSSIDBuena = bssidActual;
    ultimoCanalBueno = canal;
    rssiConexionInicial = WiFi.RSSI();

    Serial.println("Conectado a la baliza");
    Serial.print("BSSID conectado: ");
    Serial.println(bssidActual);
    Serial.print("RSSI inicial de conexion: ");
    Serial.println(rssiConexionInicial);
    return true;
  }

  Serial.println("No se pudo conectar a la baliza seleccionada");
  return false;
}

void enviarHeartbeat(String situacion, int repeticiones, String tipoAlarma, String descripcionAlarma) {
  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("No hay conexion con la baliza");
    return;
  }

  int tiempoEnBaliza = (millis() - tiempoConexionBaliza) / 1000;

  HTTPClient http;
  http.begin(SERVIDOR_LOCAL_BALIZA);
  http.addHeader("Content-Type", "application/x-www-form-urlencoded");

  String datos = "id_dispositivo_usuario=" + id_dispositivo_usuario +
                 "&situacion=" + situacion +
                 "&tiempo_en_baliza=" + String(tiempoEnBaliza) +
                 "&repeticiones=" + String(repeticiones);

  if (tipoAlarma.length() > 0) datos += "&tipo_alarma=" + tipoAlarma;
  if (descripcionAlarma.length() > 0) datos += "&descripcion_alarma=" + descripcionAlarma;

  int codigo = http.POST(datos);

  Serial.print("HTTP movil->baliza: ");
  Serial.println(codigo);

  if (codigo > 0) {
    Serial.println(http.getString());
  } else {
    Serial.println("Error enviando a baliza");
  }

  http.end();
}

void verificarCambioDeBalizaYReproducir() {
  if (WiFi.status() != WL_CONNECTED) return;

  bssidActual = WiFi.BSSIDstr();

  if (bssidActual != "" && bssidActual != bssidAnterior) {
    Serial.println("Cambio de baliza detectado");
    Serial.print("Nuevo BSSID: ");
    Serial.println(bssidActual);

    int audioBaliza = buscarAudioPorBSSID(bssidActual);

    Serial.print("audioBaliza encontrado: ");
    Serial.println(audioBaliza);

    if (audioBaliza > 0) {
      ultimoAudioBaliza = audioBaliza;
      Serial.print("Baliza identificada: ");
      Serial.println(ultimoNombreBaliza);
      reproducirAudio(audioBaliza);
    } else {
      Serial.println("No hay audio asignado para esta baliza");
      ultimoAudioBaliza = 0;
    }

    enviarHeartbeat("Navegando", 0, "", "Cambio de baliza detectado");

    bssidAnterior = bssidActual;
    tiempoConexionBaliza = millis();
    rssiConexionInicial = WiFi.RSSI();

    Serial.print("Nuevo RSSI inicial guardado: ");
    Serial.println(rssiConexionInicial);
  }
}

void forzarDesconexionPorRSSI(const char* motivo) {
  Serial.print("Desconexion forzada por RSSI: ");
  Serial.println(motivo);

  bssidActual = "";
  bssidAnterior = "";
  WiFi.disconnect(true, true);
  delay(50);
}

void verificarCaidaRSSI() {
  if (WiFi.status() != WL_CONNECTED) return;
  if (millis() - ultimoChequeoRSSI < intervaloChequeoRSSI) return;

  ultimoChequeoRSSI = millis();

  int rssiActual = WiFi.RSSI();
  int diferencia = rssiConexionInicial - rssiActual;

  Serial.print("RSSI inicial: ");
  Serial.print(rssiConexionInicial);
  Serial.print(" | RSSI actual: ");
  Serial.print(rssiActual);
  Serial.print(" | Caida: ");
  Serial.println(diferencia);

  if (rssiActual <= RSSI_ABSOLUTO_DESCONECTAR) {
    forzarDesconexionPorRSSI("RSSI absoluto bajo");
    return;
  }

  if (diferencia >= CAIDA_RSSI_PARA_DESCONECTAR) {
    forzarDesconexionPorRSSI("Caida respecto al RSSI inicial");
    return;
  }
}

void procesarBotonRepetir() {
  bool lectura = digitalRead(PIN_BOTON_REPETIR);

  if (lectura != ultimaLecturaRepetir) {
    ultimoCambioRepetir = millis();
    ultimaLecturaRepetir = lectura;
  }

  if ((millis() - ultimoCambioRepetir) > debounceDelay) {
    if (lectura != estadoEstableRepetir) {
      estadoEstableRepetir = lectura;
      if (estadoEstableRepetir == LOW) {
        Serial.println("Boton repetir presionado");
        if (ultimoAudioBaliza > 0) {
          repeticionesPendientes++;
          reproducirAudio(ultimoAudioBaliza);
        } else {
          Serial.println("No hay ultimo audio de baliza para repetir");
        }
      }
    }
  }
}

void procesarBotonSOS() {
  bool lectura = digitalRead(PIN_BOTON_SOS);

  if (lectura != ultimaLecturaSOS) {
    ultimoCambioSOS = millis();
    ultimaLecturaSOS = lectura;
  }

  if ((millis() - ultimoCambioSOS) > debounceDelay) {
    if (lectura != estadoEstableSOS) {
      estadoEstableSOS = lectura;
      if (estadoEstableSOS == LOW) {
        Serial.println("SOS activado");
        reproducirAudio(AUDIO_ALARMA_SOS);
        enviarHeartbeat("Alerta SOS", 0, "SOS", "Boton SOS presionado desde ESP32 movil");
      }
    }
  }
}

void inicializarDFPlayer() {
  Serial.println("Iniciando DFPlayer...");

  miSerial.begin(9600, SERIAL_8N1, 16, 17);
  delay(3000);

  if (!dfplayer.begin(miSerial, true, false)) {
    Serial.println("No se detecto el DFPlayer Mini");
    while (true) {
      delay(500);
    }
  }

  Serial.println("DFPlayer detectado correctamente");
  dfplayer.volume(15);
  delay(500);
}

void setup() {
  Serial.begin(115200);
  delay(2000);

  pinMode(PIN_BOTON_REPETIR, INPUT_PULLUP);
  pinMode(PIN_BOTON_SOS, INPUT_PULLUP);

  Serial.println("==================================");
  Serial.println("ESP32 MOVIL NAVICAMPUS");
  Serial.print("ID dispositivo usuario: ");
  Serial.println(id_dispositivo_usuario);
  Serial.println("==================================");

  inicializarDFPlayer();

  WiFi.mode(WIFI_STA);
  WiFi.setTxPower(WIFI_POWER_MINUS_1dBm);
  delay(200);

  WiFi.disconnect(true, true);
  delay(500);

  if (conectarAMejorBaliza()) {
    verificarCambioDeBalizaYReproducir();
    enviarHeartbeat("Navegando", 0, "", "Conexion inicial a baliza");
  }
}

void loop() {
  if (WiFi.status() != WL_CONNECTED) {
    if (millis() - ultimoIntentoReconectar >= intervaloReconectar) {
      ultimoIntentoReconectar = millis();
      Serial.println("Sin conexion, buscando otra baliza...");
      conectarAMejorBaliza();
    }
    delay(50);
    return;
  }

  verificarCaidaRSSI();
  verificarCambioDeBalizaYReproducir();
  procesarBotonRepetir();
  procesarBotonSOS();

  if (millis() - ultimoEnvioHeartbeat >= intervaloHeartbeat) {
    ultimoEnvioHeartbeat = millis();
    enviarHeartbeat("Navegando", repeticionesPendientes, "", "");
    repeticionesPendientes = 0;
  }

  delay(20);
}