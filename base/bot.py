import sys
from PIL import Image, ImageDraw, ImageFont
import random
from datetime import datetime


def get_font(font_type, size):
    font_paths = {
        "Regular": r"C:\xampp\htdocs\telegram\MagickNequi\base\Manrope\static\Manrope-Regular.ttf",
        "Medium": r"C:\xampp\htdocs\telegram\MagickNequi\base\Manrope\static\Manrope-Medium.ttf",
        "Light": r"C:\xampp\htdocs\telegram\MagickNequi\base\Manrope\static\Manrope-Light.ttf"
    }

    if font_type not in font_paths:
        raise ValueError(f"Fuente desconocida: {font_type}. Opciones válidas: {list(font_paths.keys())}")
    
    return ImageFont.truetype(font_paths[font_type], size)


def generateBaseNequi3(imagen_path, nombre, telefono, dinero, salida_path):
    # Tu código de la función editar_imagen...
    imagen = Image.open(imagen_path)
    dibujo = ImageDraw.Draw(imagen)
    
    # Definir las coordenadas (x, y) para cada texto (donde termina el texto)
    coord_nombre = (86, 1063)  # Coordenadas para el Nombre
    coord_referencia = (86, 1660)  # Coordenadas para la Referencia
    coord_telefono = (86, 1360)  # Coordenadas para el Teléfono
    coord_fecha1 = (86, 1510)  # Coordenadas para la Fecha
    coord_fecha2 = (998, 1217)  # Coordenadas para la Fecha
    coord_dinero = (86, 1210)  # Coordenadas para el Dinero
    coord_dinero_disponible = (213, 1760)  # Coordenadas para el Dinero Disponible

    # Generar un número aleatorio para la referencia
    referencia = f"M155{random.randint(11111, 99999)}"

    # Obtener la fecha actual
    fecha_actual = datetime.now()
    meses = [
        "enero", "febrero", "marzo", "abril", "mayo", "junio",
        "julio", "agosto", "septiembre", "octubre", "noviembre", "diciembre"
    ]
    dia = fecha_actual.day
    mes = meses[fecha_actual.month - 1]
    anio = fecha_actual.year
    hora = fecha_actual.strftime("%I:%M %p").lower().replace("am", "a. m.").replace("pm", "p. m.")
    fecha1 = f"{dia} de {mes} de"
    fecha2 = f"{anio} a las {hora}"

    fechaFinal = f"{fecha1} {fecha2}"

    # Formato de el dinero
    dinero = ''.join([c for c in dinero if c.isdigit()])
    dinero = f"{int(dinero):,}".replace(",", ".")
    # Formatear el teléfono con espacios
    telefono_formateado = f"{telefono[:3]} {telefono[3:6]} {telefono[6:]}"

    # # Función para calcular la posición inicial del texto basado en su ancho
    # def calcular_inicio(dibujo, texto, fuente, coord_fin):
    #     ancho_texto = dibujo.textbbox((0, 0), texto, font=fuente)[2]
    #     return (coord_fin[0] - ancho_texto, coord_fin[1])  # Ajustar para que termine en la coordenada dada

    # # Calcular las posiciones ajustadas
    # inicio_nombre = calcular_inicio(dibujo, nombre, get_font("Regular", 40), coord_nombre)
    # inicio_referencia = calcular_inicio(dibujo, referencia, get_font("Regular", 40), coord_referencia)
    # inicio_telefono = calcular_inicio(dibujo, telefono_formateado, get_font("Regular", 40), coord_telefono)
    # inicio_fecha1 = calcular_inicio(dibujo, fecha1, get_font("Regular", 40), coord_fecha1)
    # inicio_fecha2 = calcular_inicio(dibujo, fecha2, get_font("Regular", 40), coord_fecha2)
    # inicio_dinero = calcular_inicio(dibujo, f"$ {dinero},00", get_font("Regular", 40), coord_dinero)
    # # inicio_dinero_disponible = calcular_inicio(dibujo, f"$ {dinero_formateado},", fuente_media, coord_dinero_disponible)

    # Dibujar el texto en las posiciones calculadas
    dibujo.text(coord_nombre, nombre, fill=(35, 17, 33), font=get_font("Regular", 40))
    dibujo.text(coord_referencia, referencia, fill=(35, 17, 33), font=get_font("Regular", 40))
    dibujo.text(coord_telefono, telefono_formateado, fill=(35, 17, 33), font=get_font("Regular", 40))
    dibujo.text(coord_fecha1, fechaFinal, fill=(35, 17, 33), font=get_font("Regular", 40))
    # dibujo.text(inicio_fecha2, fecha2, fill=(35, 17, 33), font=get_font("Regular", 40))
    dibujo.text(coord_dinero, f"$ {dinero},00", fill=(35, 17, 33), font=get_font("Regular", 40))

    # Guardar la imagen editada
    imagen.save(salida_path)
    print(f"Imagen guardada en {salida_path}")




if __name__ == "__main__":
    if len(sys.argv) != 5:  # Cambia a 5 argumentos
        print("Uso: bot.py nombre telefono dinero salida_path")
        sys.exit(1)

    nombre = sys.argv[1]
    telefono = sys.argv[2]
    dinero = sys.argv[3]
    salida_path = sys.argv[4]  # Obtener el nombre del archivo de salida

    imagen_path = r"C:\xampp\htdocs\telegram\MagickNequi\base\base_clean.png"  # Ajusta la ruta de la imagen base

    generateBaseNequi3(imagen_path, nombre, telefono, dinero, salida_path)
