# Konfigurasi otomatis MikroTik RB951-2n (RouterOS 6.49.20) untuk MonSI Lab Skripsi
:delay 15s;

/system identity set name=MikroTik-MonSI
/system clock set time-zone-name=Asia/Jakarta
/system ntp client set enabled=yes primary-ntp=162.159.200.1 secondary-ntp=162.159.200.123

# IP Interfaces: ether1 WAN Kampus, ether2 Admin WinBox, wlan1 Hotspot Lab Skripsi
/ip address add address=10.5.6.106/24 interface=ether1 comment="WAN Kampus"
/ip address add address=192.168.88.1/24 interface=ether2 comment="Admin LAN WinBox"
/ip address add address=192.168.50.1/24 interface=wlan1 comment="Hotspot Lab Skripsi"

# Aktifkan Wi-Fi bawaan RB951-2n (Open Wi-Fi, channel 6, login via Captive Portal NIM)
/interface wireless set [ find default-name=wlan1 ] disabled=no mode=ap-bridge ssid="Lab-Skripsi-SI" band=2ghz-b/g/n channel-width=20mhz frequency=2437 wireless-protocol=802.11

# DHCP Pool & Server (ether2 untuk Admin WinBox, wlan1 untuk Hotspot Mahasiswa)
/ip pool add name=pool-admin ranges=192.168.88.10-192.168.88.50
/ip pool add name=pool-hotspot ranges=192.168.50.10-192.168.50.250
/ip dhcp-server network add address=192.168.88.0/24 gateway=192.168.88.1 dns-server=10.5.6.102,8.8.8.8
/ip dhcp-server network add address=192.168.50.0/24 gateway=192.168.50.1 dns-server=10.5.6.102
/ip dhcp-server add name=dhcp-admin interface=ether2 address-pool=pool-admin disabled=no
/ip dhcp-server add name=dhcp-hotspot interface=wlan1 address-pool=pool-hotspot disabled=no

# DNS & Default Gateway Kampus
/ip dns set servers=10.5.6.102,8.8.8.8 allow-remote-requests=yes
/ip route add dst-address=0.0.0.0/0 gateway=10.5.6.1

# Firewall NAT & Filter (DNS ke AdGuard tanpa NAT + paksa port 53 + blokir DoT 853)
/ip firewall nat add chain=srcnat src-address=192.168.50.0/24 dst-address=10.5.6.102 action=accept comment="Direct DNS to AdGuard"
/ip firewall nat add chain=srcnat out-interface=ether1 action=masquerade comment="NAT Internet via WAN Kampus"
/ip firewall nat add chain=pre-hotspot in-interface=wlan1 hotspot=auth protocol=udp dst-port=53 action=dst-nat to-addresses=10.5.6.102 to-ports=53 comment="Force UDP DNS to AdGuard"
/ip firewall nat add chain=pre-hotspot in-interface=wlan1 hotspot=auth protocol=tcp dst-port=53 action=dst-nat to-addresses=10.5.6.102 to-ports=53 comment="Force TCP DNS to AdGuard"
/ip firewall filter add chain=forward in-interface=wlan1 protocol=tcp dst-port=853 action=drop comment="Block Private DNS DoT"

# Koneksi FreeRADIUS (CT 102 - 10.5.6.103)
/radius add service=hotspot address=10.5.6.103 secret=<GANTI_RADIUS_SECRET> authentication-port=1812 accounting-port=1813 timeout=3000ms
/radius incoming set accept=yes port=3799

# Hotspot Lab Skripsi (maks 2 perangkat/NIM, idle 60 menit) & Walled Garden
/ip hotspot profile add name=hsprof-monsi hotspot-address=192.168.50.1 html-directory=hotspot login-by=http-pap use-radius=yes radius-accounting=yes radius-interim-update=00:05:00
/ip hotspot user profile set default shared-users=2
/ip hotspot add name=hs-lab-skripsi interface=wlan1 address-pool=pool-hotspot profile=hsprof-monsi idle-timeout=01:00:00 disabled=no
/ip hotspot walled-garden ip add action=accept dst-address=10.5.6.104 comment="MonSI Captive Portal"
/ip hotspot walled-garden ip add action=accept dst-address=10.5.6.102 comment="AdGuard & NPM"
