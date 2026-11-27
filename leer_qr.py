# leer_qr.py
import sys
from PIL import Image
from pyzbar.pyzbar import decode

try:
    img = Image.open(sys.argv[1])
    result = decode(img)
    if result:
        print(result[0].data.decode("utf-8"))
    else:
        print("❌ No se encontró ningún código QR.")
except Exception as e:
    print("❌ Error al leer el QR:", e)
