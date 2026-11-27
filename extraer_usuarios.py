import json
import re
import os
import sqlite3
from datetime import datetime

LOG_FILE = "registro_de_actualizaciones.log"
JSON_FILE = "usuarios.json"
DB_FILE = "usuarios.db"

def parse_date(date_str):
    try:
        dt = datetime.strptime(date_str, "%d/%m/%Y|%H:%M:%S")
        return dt.strftime("%Y-%m-%d %H:%M:%S")
    except Exception:
        return date_str

def is_private_update(payload):
    # Verificar si es un mensaje directo
    if "message" in payload and "chat" in payload["message"]:
        return payload["message"]["chat"].get("type") == "private"
    
    # Verificar si es un callback query (botones inline)
    if "callback_query" in payload:
        cb = payload["callback_query"]
        if "message" in cb and "chat" in cb["message"]:
            return cb["message"]["chat"].get("type") == "private"
        return True  # Si no tiene mensaje asociado (inline query callback), se considera directo
        
    # Consultas inline (ej. escribir @bot username)
    if "inline_query" in payload:
        return True
        
    # Mensaje editado
    if "edited_message" in payload and "chat" in payload["edited_message"]:
        return payload["edited_message"]["chat"].get("type") == "private"
        
    # Miembro del chat (bot bloqueado/desbloqueado)
    if "my_chat_member" in payload and "chat" in payload["my_chat_member"]:
        return payload["my_chat_member"]["chat"].get("type") == "private"
        
    if "chat_member" in payload and "chat" in payload["chat_member"]:
        return payload["chat_member"]["chat"].get("type") == "private"

    return False

def yield_log_entries(file_path):
    entry_date = None
    entry_lines = []
    line_pattern = re.compile(r"^(\d{2}/\d{2}/\d{4}\|\d{2}:\d{2}:\d{2})\s+-\s+(.*)$")
    
    with open(file_path, "r", encoding="utf-8", errors="ignore") as f:
        for line_num, line in enumerate(f, 1):
            match = line_pattern.match(line)
            if match:
                if entry_date and entry_lines:
                    yield entry_date, "".join(entry_lines)
                entry_date, first_part = match.groups()
                entry_lines = [first_part]
            else:
                if entry_date:
                    entry_lines.append(line)
            
            if line_num % 500000 == 0:
                print(f"Leidas {line_num} lineas...")
                
        if entry_date and entry_lines:
            yield entry_date, "".join(entry_lines)

def extract_users_from_log():
    extracted_users = {}

    if not os.path.exists(LOG_FILE):
        print(f"Error: El archivo {LOG_FILE} no existe.")
        return extracted_users

    print(f"Analizando {LOG_FILE} buscando unicamente chats privados...")
    
    parsed_count = 0
    private_count = 0
    for date_str, json_str in yield_log_entries(LOG_FILE):
        json_str = json_str.strip()
        if not json_str:
            continue
            
        try:
            payload = json.loads(json_str)
            parsed_count += 1
        except Exception:
            continue

        # Filtrar: solo procesar si la interaccion es privada
        if not is_private_update(payload):
            continue
            
        private_count += 1

        user_data = None
        if "message" in payload and "from" in payload["message"]:
            user_data = payload["message"]["from"]
        elif "callback_query" in payload and "from" in payload["callback_query"]:
            user_data = payload["callback_query"]["from"]
        elif "inline_query" in payload and "from" in payload["inline_query"]:
            user_data = payload["inline_query"]["from"]
        elif "edited_message" in payload and "from" in payload["edited_message"]:
            user_data = payload["edited_message"]["from"]
        elif "my_chat_member" in payload and "from" in payload["my_chat_member"]:
            user_data = payload["my_chat_member"]["from"]
        elif "chat_member" in payload and "from" in payload["chat_member"]:
            user_data = payload["chat_member"]["from"]

        if user_data and "id" in user_data:
            user_id = str(user_data["id"])
            timestamp = parse_date(date_str)

            if user_id not in extracted_users:
                extracted_users[user_id] = {
                    "id": user_data["id"],
                    "first_name": user_data.get("first_name", "N/A"),
                    "last_name": user_data.get("last_name", "N/A"),
                    "username": user_data.get("username", "N/A"),
                    "language_code": user_data.get("language_code", "N/A"),
                    "is_premium": user_data.get("is_premium", False),
                    "first_contact": timestamp
                }
            else:
                current_first = extracted_users[user_id]["first_contact"]
                if timestamp < current_first:
                    extracted_users[user_id]["first_contact"] = timestamp

    print(f"Se decodificaron {parsed_count} payloads de Telegram ({private_count} en chat privado).")
    print(f"Se encontraron {len(extracted_users)} usuarios unicos con chat privado.")
    return extracted_users

def save_to_json(users):
    # Guardar JSON limpio solo con chats privados
    with open(JSON_FILE, "w", encoding="utf-8") as f:
        json.dump(users, f, indent=4, ensure_ascii=False)
    print(f"Guardados {len(users)} usuarios en {JSON_FILE}.")

def save_to_sqlite(users):
    print(f"Guardando usuarios privados en la base de datos SQLite ({DB_FILE})...")
    
    # Eliminar base de datos previa si existe para evitar residuos de usuarios de grupo
    if os.path.exists(DB_FILE):
        try:
            os.remove(DB_FILE)
        except Exception:
            pass

    conn = sqlite3.connect(DB_FILE)
    cursor = conn.cursor()

    cursor.execute("""
        CREATE TABLE IF NOT EXISTS usuarios (
            id INTEGER PRIMARY KEY,
            first_name TEXT,
            last_name TEXT,
            username TEXT,
            language_code TEXT,
            is_premium INTEGER,
            first_contact TEXT
        )
    """)

    for user_id, info in users.items():
        cursor.execute("""
            INSERT OR REPLACE INTO usuarios (id, first_name, last_name, username, language_code, is_premium, first_contact)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        """, (
            info["id"],
            info["first_name"],
            info["last_name"],
            info["username"],
            info["language_code"],
            1 if info["is_premium"] else 0,
            info["first_contact"]
        ))

    conn.commit()
    conn.close()
    print(f"Base de datos {DB_FILE} actualizada con exito!")

if __name__ == "__main__":
    extracted = extract_users_from_log()
    if extracted:
        save_to_json(extracted)
        save_to_sqlite(extracted)
