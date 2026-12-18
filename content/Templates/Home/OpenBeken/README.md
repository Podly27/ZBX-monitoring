# OpenBeken smart plug by HTTP

[English](#english) | [Česky](#česky)

## English

The [Zabbix 8.0 template](template_openbeken_smart_plug_http.yaml) includes 158 items and a dashboard for OpenBeken / OpenRTL smart plugs with energy metering.

1. Import the YAML file and link the template to a host. Set the host interface IP address or DNS name to the plug address. The HTTP items use `{HOST.CONN}`.
2. Adjust `{$OBK.SCHEME}` and `{$OBK.PORT}` as needed. The defaults are HTTP and port 80.
3. Check `obk.raw.info`, `obk.raw.status`, `obk.raw.web` and energy readings in **Latest data**. The Zabbix server or proxy needs ICMP ping support for the reachability checks.

### When the plug is offline

The three HTTP items discard connection errors before processing the response. Five energy totals discard calculation errors caused by missing input or division by zero. Outages do not add artificial zeros to energy readings. The five-minute alert for missing `obk.raw.status` data depends on the ICMP unavailability trigger.

Previously unsupported items may remain in that state until a valid reading arrives.

## Česky

[Šablona pro Zabbix 8.0](template_openbeken_smart_plug_http.yaml) obsahuje 158 položek a dashboard pro zásuvky OpenBeken / OpenRTL s měřením spotřeby.

1. Importujte YAML a připojte šablonu k hostu. Jako adresu rozhraní nastavte IP nebo DNS zásuvky. HTTP položky používají `{HOST.CONN}`.
2. Podle zařízení upravte `{$OBK.SCHEME}` a `{$OBK.PORT}`. Výchozí spojení používá HTTP na portu 80.
3. V Latest data ověřte `obk.raw.info`, `obk.raw.status`, `obk.raw.web` a měření spotřeby. Pro kontrolu ICMP musí Zabbix server nebo proxy podporovat ping.

### Výpadky

Tři HTTP položky zahazují chyby síťového spojení před zpracováním odpovědi. Pět součtů spotřeby zahazuje chyby způsobené chybějícím vstupem nebo dělením nulou. Výpadek tak do spotřeby nezapisuje falešné nuly. Upozornění na pět minut bez dat z `obk.raw.status` závisí na triggeru nedostupnosti přes ICMP.

Položky ve stavu Unsupported před aktualizací mohou v tomto stavu zůstat až do přijetí platných dat.
