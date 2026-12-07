# Ubiquiti airCube

[English](#english) | [Česky](#česky)

## English

HTTP monitoring of airCube APs, including Wi-Fi client discovery. Requires Python 3.9+ and requests. Set HOSTS in collector.py to your AP addresses, install collector.py in /opt/aircube-monitor and aircube-monitor.service in systemd, then enable the service. Import template-aircube-http.json, link it to the AP host, configure its interface and set {$AIRCUBE.USERNAME} and secret {$AIRCUBE.PASSWORD}. The collector accepts the AP certificates without CA validation. The template dashboard uses the custom Grafana Metrics widget, which is not included in this repository; install it separately or replace the affected dashboard widgets. The template has been tested with Zabbix 8.0; older versions are not confirmed.

## Česky

HTTP monitoring airCube AP včetně discovery Wi-Fi klientů. Vyžaduje Python 3.9+ a requests. V collector.py nastavte HOSTS na adresy svých AP, nainstalujte collector.py do /opt/aircube-monitor a aircube-monitor.service do systemd a službu zapněte. Importujte template-aircube-http.json, připojte ji k hostu AP, nastavte jeho rozhraní a makra {$AIRCUBE.USERNAME} a tajné {$AIRCUBE.PASSWORD}. Kolektor přijímá certifikáty AP bez ověření CA. Dashboard šablony používá vlastní widget Grafana Metrics, který není součástí tohoto repozitáře; nainstalujte jej samostatně nebo dotčené widgety nahraďte. Šablona byla ověřena se Zabbix 8.0; starší verze nejsou potvrzeny.
