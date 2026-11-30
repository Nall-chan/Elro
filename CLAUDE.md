@.claude-rules/symcon-module-rules.md
@STATUS.md

# Diese Library: ELRO  

- Diese Library dient zur Anbindung des ELRO HE853 / AB600 USB-Stick an die Software Symcon, um Aktoren auf Basis von 433Mhz zu steuern. Sie stellt die notwendigen Module und Funktionen bereit, um Intertechno / ELRO und ähnliche 433Mhz Aktoren in Symcon zu integrieren und zu steuern.
- Die Library ist so konzipiert, dass sie leicht erweiterbar ist.
- Offen:
  - Erweiterung um LAN-Gateway
  - Nutzung des CUL mit culfw (CUL-Firmware) zur Ansteuerung von Aktoren
  - Unterstützung weiterer Protokolle (z.B. HomeEasy, Brennenstuhl, etc.)
- Quellen welche für die Entwicklung genutzt wurden.
  - Protokollbeschreibung:
    - https://wiki.fhem.de/wiki/Intertechno_Code_Berechnung
  - Mitschnitte des USB-Sticks
  - https://github.com/topics/culfw
    - https://github.com/tostmann/a-culfw
  - https://github.com/joba-1/IntertechnoGateway
  - https://github.com/tobiges/intertechno
  