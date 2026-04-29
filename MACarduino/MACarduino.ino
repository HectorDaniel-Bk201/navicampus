#include <WiFi.h>
#include "esp_system.h"
#include "esp_mac.h"

void setup() {
  Serial.begin(115200);
  delay(2000);

  uint8_t macSTA[6];
  uint8_t macAP[6];

  esp_read_mac(macSTA, ESP_MAC_WIFI_STA);
  esp_read_mac(macAP, ESP_MAC_WIFI_SOFTAP);

  Serial.println("=== DATOS MAC ESP32 ===");

  Serial.printf("MAC STA: %02X:%02X:%02X:%02X:%02X:%02X\n",
                macSTA[0], macSTA[1], macSTA[2],
                macSTA[3], macSTA[4], macSTA[5]);

  Serial.printf("MAC AP:  %02X:%02X:%02X:%02X:%02X:%02X\n",
                macAP[0], macAP[1], macAP[2],
                macAP[3], macAP[4], macAP[5]);
}

void loop() {
}