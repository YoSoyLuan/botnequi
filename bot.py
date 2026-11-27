import sys
from PIL import Image, ImageDraw, ImageFont
import random
from datetime import datetime


def get_font(font_type, size):
    font_paths = {
        "Regular": r"Manrope\static\Manrope-Regular.ttf",
        "Medium": r"Manrope\static\Manrope-Medium.ttf",
        "Light": r"Manrope\static\Manrope-Light.ttf"
    }

    if font_type not in font_paths:
        raise ValueError(f"Fuente desconocida: {font_type}. Opciones válidas: {list(font_paths.keys())}")
    
    return ImageFont.truetype(font_paths[font_type], size)


def generateBaseNequi1(imagen_path, nombre, telefono, dinero, salida_path):
    # Tu código de la función editar_imagen...
    imagen = Image.open(imagen_path)
    dibujo = ImageDraw.Draw(imagen)
 
    # Definir las coordenadas (x, y) para cada texto
    coord_nombre = (47, 245)  # Coordenadas para el Nombre
    coord_referencia = (47, 332)  # Coordenadas para la Referencia
    coord_telefono = (47, 417)  # Coordenadas para el Teléfono
    coord_fecha = (47, 504)  # Coordenadas para la Fecha
    coord_dinero = (47, 590)  # Coordenadas para el Dinero
    coord_dinero_disponible = (112, 733)  # Coordenadas para el Dinero Disponible

    # Generar un número aleatorio para la referencia
    referencia = f"M{random.randint(111111, 999999)}"

    # Obtener la fecha actual
    fecha_actual = datetime.now()

    # Lista de meses en español
    meses = [
        "enero", "febrero", "marzo", "abril", "mayo", "junio",
        "julio", "agosto", "septiembre", "octubre", "noviembre", "diciembre"
    ]

    # Formato de la fecha en español
    dia = fecha_actual.day
    mes = meses[fecha_actual.month - 1]  # Ajuste por índice (0-11)
    anio = fecha_actual.year
    hora = fecha_actual.strftime("%I:%M %p").lower().replace("am", "a. m.").replace("pm", "p. m.")
    
    # Crear la cadena de fecha
    fecha = f"{dia} de {mes} de {anio}, {hora}"

    # Dibujar el texto en las coordenadas especificadas
    dibujo.text(coord_nombre, f"{nombre.upper()}", fill=(35, 17, 33), font=get_font("Regular", 23.5))  # Convertir nombre a mayúsculas
    dibujo.text(coord_referencia, f"{referencia}", fill=(35, 17, 33), font=get_font("Regular", 23.5))
    dibujo.text(coord_telefono, f"{telefono}", fill=(35, 17, 33), font=get_font("Regular", 23.5))
    dibujo.text(coord_fecha, f"{fecha}", fill=(35, 17, 33), font=get_font("Regular", 23.5))
    dibujo.text(coord_dinero, f"$ {dinero},00", fill=(35, 17, 33), font=get_font("Regular", 23.5))

    dibujo.text(coord_dinero_disponible, f"$ {dinero},", fill=(120, 120, 120), font=get_font("Medium", 21))
    # Calcular la posición para los ceros más pequeños
    # Obtener las coordenadas de la caja delimitadora del texto principal
    caja_dinero = dibujo.textbbox(coord_dinero_disponible, f"$ {dinero},", font=get_font("Medium", 21))
    ancho_dinero = caja_dinero[2] - caja_dinero[0]  # Calcular el ancho usando las coordenadas [left, top, right, bottom]

    # Definir nuevas coordenadas justo al final del texto principal
    coord_ceros_pequenos = (coord_dinero_disponible[0] + ancho_dinero, coord_dinero_disponible[1] + 6)  # Ajuste vertical para alineación

    # Dibujar los ceros con la fuente pequeña
    dibujo.text(coord_ceros_pequenos, "00", fill=(117, 117, 117), font=get_font("Medium", 16))

    # Guardar la imagen editada
    imagen.save(salida_path)
    print(f"Imagen guardada en {salida_path}")


def generateBaseNequi2(imagen_path, nombre, telefono, dinero, salida_path):
    # Tu código de la función editar_imagen...
    imagen = Image.open(imagen_path)
    dibujo = ImageDraw.Draw(imagen)
    
    # Definir las coordenadas (x, y) para cada texto
    coord_nombre = (90, 540)  # Coordenadas para el Nombre
    coord_referencia = (90, 1180)  # Coordenadas para la Referencia
    coord_telefono = (90, 860)  # Coordenadas para el Teléfono
    coord_fecha = (90, 1019)  # Coordenadas para la Fecha
    coord_dinero = (90, 700)  # Coordenadas para el Dinero
    coord_dinero_disponible = (229, 1466)  # Coordenadas para el Dinero Disponible

    # Generar un número aleatorio para la referencia
    referencia = f"M{random.randint(111111, 999999)}"

    # Obtener la fecha actual
    fecha_actual = datetime.now()

    # Lista de meses en español
    meses = [
        "enero", "febrero", "marzo", "abril", "mayo", "junio",
        "julio", "agosto", "septiembre", "octubre", "noviembre", "diciembre"
    ]

    # Formato de la fecha en español
    dia = fecha_actual.day
    mes = meses[fecha_actual.month - 1]  # Ajuste por índice (0-11)
    anio = fecha_actual.year
    hora = fecha_actual.strftime("%I:%M %p").lower().replace("am", "a. m.").replace("pm", "p. m.")
    
    # Crear la cadena de fecha
    fecha = f"{dia} de {mes} de {anio} a las {hora}"

    # Dibujar el texto en las coordenadas especificadas
    dibujo.text(coord_nombre, f"{nombre.title()}", fill=(35, 17, 33), font=get_font("Regular", 45))
    dibujo.text(coord_referencia, f"{referencia}", fill=(35, 17, 33), font=get_font("Regular", 45))
    dibujo.text(coord_telefono, f"{telefono[:3]} {telefono[3:6]} {telefono[6:]}", fill=(35, 17, 33), font=get_font("Regular", 45))
    dibujo.text(coord_fecha, f"{fecha}", fill=(35, 17, 33), font=get_font("Regular", 45))
    dibujo.text(coord_dinero, f"$ {dinero},00", fill=(35, 17, 33), font=get_font("Regular", 45))

    dibujo.text(coord_dinero_disponible, f"$ {dinero},", fill=(99, 99, 99), font=get_font("Regular", 39))
    # Calcular la posición para los ceros más pequeños
    # Obtener las coordenadas de la caja delimitadora del texto principal
    caja_dinero = dibujo.textbbox(coord_dinero_disponible, f"$ {dinero},", font=get_font("Regular", 39))
    ancho_dinero = caja_dinero[2] - caja_dinero[0]  # Calcular el ancho usando las coordenadas [left, top, right, bottom]

    # Definir nuevas coordenadas justo al final del texto principal
    coord_ceros_pequenos = (coord_dinero_disponible[0] + ancho_dinero, coord_dinero_disponible[1] + 6)  # Ajuste vertical para alineación

    # Dibujar los ceros con la fuente pequeña
    dibujo.text(coord_ceros_pequenos, "00", fill=(99, 99, 99), font=get_font("Regular", 32))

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

    imagen_path = r"base1\base_clean.png"  # Ajusta la ruta de la imagen base

    generateBaseNequi1(imagen_path, nombre, telefono, dinero, salida_path)
