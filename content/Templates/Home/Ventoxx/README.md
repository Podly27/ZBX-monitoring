# Ventoxx HTTP

[English](#english) | [Česky](#česky)

## English

This template monitors a Ventoxx decentralized ventilation unit with heat recovery (a room heat recovery ventilator). It reads the unit's status over the local network using `POST /getstate` and Zabbix HTTP agent; no script is needed on the device. Ventoxx Harmony Wi-Fi is an example of this type of unit; the exact model and firmware compatibility of this template have not been verified. Other models must provide the same endpoint and response fields.

### What it monitors

- Fan speed (levels 1–3; 0 means off or unknown) and raw fan state.
- Device role: stand-alone, master or slave.
- Paired-unit connection error, display state and buzzer state.
- Availability of data from the device API.

Triggers report missing API data and a paired-unit connection error. An optional trigger for fan speed 0 is disabled by default.

### Setup

1. Import `template_ventoxx_http.yaml` and link **Template Ventoxx HTTP** to a host.
2. Set `{$VENTOXX.ADDRESS}` on the host to the IP address or DNS name of your unit. The address in the template is only a documentation example.
3. If necessary, adjust `{$VENTOXX.SCHEME}`, `{$VENTOXX.PORT}`, `{$VENTOXX.PATH.STATE}`, `{$VENTOXX.TIMEOUT}`, `{$VENTOXX.UPDATE}` and `{$VENTOXX.NODATA}`. Set `{$VENTOXX.ALERT.SPEED0}` to `1` to enable the speed 0 alert.
4. Check **Latest data** for `ventoxx.dstate` and the other dependent items. The raw JSON has history disabled. Network failures are discarded before JSON parsing. The API alert fires after five minutes without a device state by default. The Zabbix server or proxy must be able to reach the unit.

The template is exported in Zabbix 8.0 format; verify the import and monitoring against your own Zabbix version and device before relying on it.

## Česky

Šablona monitoruje decentralizovanou větrací jednotku Ventoxx s rekuperací tepla, tedy pokojovou rekuperační jednotku. Stav načítá v místní síti přes `POST /getstate` pomocí Zabbix HTTP agenta; v jednotce není potřeba žádný skript. Příkladem tohoto typu zařízení je Ventoxx Harmony Wi-Fi; přesný model a verze firmwaru kompatibilní s touto šablonou nebyly ověřeny. Jiné modely musí poskytovat stejný endpoint a stejná pole v odpovědi.

### Co monitoruje

- Stupeň ventilátoru (1–3; 0 znamená vypnuto nebo neznámý stav) a jeho surový stav.
- Roli jednotky: samostatná, řídicí (master) nebo podřízená (slave).
- Chybu spojení se spárovanou jednotkou, stav displeje a zvukové signalizace.
- Dostupnost dat z API zařízení.

Triggery upozorňují na chybějící data z API a chybu spojení se spárovanou jednotkou. Volitelný trigger pro nulový stupeň ventilátoru je ve výchozím stavu vypnutý.

### Nastavení

1. Importujte `template_ventoxx_http.yaml` a připojte **Template Ventoxx HTTP** k hostu.
2. Na hostu nastavte makro `{$VENTOXX.ADDRESS}` na IP adresu nebo DNS název své jednotky. Adresa v šabloně je pouze dokumentační příklad.
3. Podle potřeby upravte makra `{$VENTOXX.SCHEME}`, `{$VENTOXX.PORT}`, `{$VENTOXX.PATH.STATE}`, `{$VENTOXX.TIMEOUT}`, `{$VENTOXX.UPDATE}` a `{$VENTOXX.NODATA}`. Nastavením `{$VENTOXX.ALERT.SPEED0}` na `1` zapnete upozornění na nulový stupeň ventilátoru.
4. V **Latest data** ověřte `ventoxx.dstate` a další závislé položky. Historie surového JSON je vypnutá. Šablona zahazuje síťové chyby před zpracováním JSON. Ve výchozím nastavení upozorní po pěti minutách bez údaje o stavu zařízení. Zabbix server nebo proxy musí mít k jednotce síťový přístup.

Šablona je exportována ve formátu Zabbix 8.0; před použitím ověřte import i monitoring se svou verzí Zabbixu a svým zařízením.
