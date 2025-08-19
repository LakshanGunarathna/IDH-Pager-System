import time
import sqlite3
import uuid
import RPi.GPIO as GPIO
from datetime import datetime
from LoRa import LoRa

# LoRa module configurations
resetPin = 25
DIO0Pin = 24
Frequency = 433
SF = 7
BW = 125
crc = 5
power = 17
RFO = False
crcCheck = True
syncWord = 243  # Decimal format of 0x38

lora = LoRa(resetPin, Frequency, SF, BW, crc, power, RFO, crcCheck, syncWord)

# Path to the SQLite database
DB_PATH = '/var/www/html/db/medilink_pager.db'


def send_message(message, timeout=2000):
    """Send a message via LoRa."""
    message_bytes = bytes(message, 'utf-8')
    lora.transmit(list(message_bytes), timeout)


def receive_message(channel):
    """Callback function for receiving messages via LoRa."""
    try:
        received_message = bytes(lora.read()).decode("ascii", 'ignore').strip()
        print(f"Received message: {received_message}")
        process_message(received_message)
    except Exception as e:
        print(f"Error in receiving message: {e}")


def process_message(received_message):
    """Process received message and determine action."""
    parts = received_message.split("|")

    if len(parts) < 3:
        print(f"Invalid message structure: {received_message}")
        return

    central_hub_id, serial_number, message_type = parts[:3]

    # Validate Central Hub ID
    if central_hub_id != "CH-01":
        print("Invalid Central Hub ID received.")
        return

    # Validate Pager Serial Number
    pager_type = get_pager_type(serial_number)
    if not pager_type:
        print(f"Serial number {serial_number} not found in pager module.")
        return

    # **Handle Module Sync (Using Your Existing Logic)**
    if message_type.startswith("SYNC"):
        handle_sync_message(serial_number, pager_type, central_hub_id)
        return

    #  **Handle Ward Alert (WALT)**
    if message_type == "WALT" and len(parts) >= 6:
        handle_ward_alert(parts, serial_number)
        return

    # **Handle Doctor Login (LOGIN)**
    if message_type == "LOGIN" and len(parts) >= 5:
        handle_doctor_login(parts)
        return

    # Handle Delivery Response (DIVR)
    if message_type == "DIVR" and len(parts) >= 6:
        handle_delivery_response(parts)
        return

    # Handle Acceptance Response (ACPT)
    if message_type == "ACPT" and len(parts) >= 6:
        handle_acceptance_response(parts)
        return

    # Handle Cancellation Response (CANC)
    if message_type == "CANC" and len(parts) >= 6:
        handle_cancellation_response(parts)
        return

    # Handle Forward Response (FWRD)
    if message_type == "FWRD" and len(parts) >= 6:
        handle_forward_response(parts)
        return

    # Handle Not Answered Response (NANS)
    if message_type == "NANS" and len(parts) >= 6:
        handle_not_answered_response(parts)
        return

    # **Handle Doctor Logout (LOGOUT)**
    if message_type == "LOGOUT" and len(parts) >= 4:
        handle_doctor_logout(parts)
        return

    print(f"Unknown message type: {message_type}")

def handle_doctor_logout(parts):
    """Handles doctor logout by updating doctor status and setting logout time."""
    _, serial_number, _, doctor_id, *_ = parts  # Extract relevant parts

    try:
        conn = sqlite3.connect(DB_PATH)
        cursor = conn.cursor()

        # Check if doctor exists
        cursor.execute("SELECT doctor_number FROM doctor WHERE doctor_number = ?", (doctor_id,))
        doctor_record = cursor.fetchone()

        if not doctor_record:
            print(f"Doctor {doctor_id} not found in the database.")
            return

        # Update doctor table: Set on_duty = 'no'
        cursor.execute("UPDATE doctor SET on_duty = 'no' WHERE doctor_number = ?", (doctor_id,))

        # Update logout time in doctor_module table
        current_time = get_current_datetime()
        cursor.execute("""
            UPDATE doctor_module 
            SET logout_datetime = ? 
            WHERE doctor_id = ?
        """, (current_time, doctor_id))

        conn.commit()
        print(f"Doctor {doctor_id} successfully logged out.")

    except sqlite3.Error as err:
        print(f"Database error while updating doctor logout: {err}")
    finally:
        cursor.close()
        conn.close()


def handle_delivery_response(parts):
    """Handles the delivery confirmation response (DIVR)."""
    _, serial_number, _, transaction_id, doctor_id, ward_id = parts

    try:
        conn = sqlite3.connect(DB_PATH)
        cursor = conn.cursor()

        # Update transaction log: Set delivered = 'success'
        cursor.execute("UPDATE log SET delivered = 'success' WHERE transaction_id = ?", (transaction_id,))
        conn.commit()

        # Forward message to ward module
        ward_pager_serial = get_ward_pager_serial(ward_id)
        if ward_pager_serial:
            response_message = f"{ward_pager_serial}|CH-01|DIVR|{doctor_id}|{ward_id}|NA"
            send_message(response_message)
            print(f"Delivery response sent to ward module: {response_message}")

    except sqlite3.Error as err:
        print(f"Database error while updating delivery response: {err}")
    finally:
        cursor.close()
        conn.close()


def handle_acceptance_response(parts):
    """Handles the acceptance response (ACPT)."""
    _, serial_number, _, transaction_id, doctor_id, ward_id = parts

    try:
        conn = sqlite3.connect(DB_PATH)
        cursor = conn.cursor()

        # Update transaction log: Set response = 'accept'
        cursor.execute("UPDATE log SET response = 'accept' WHERE transaction_id = ?", (transaction_id,))
        conn.commit()

        # Forward message to ward module
        ward_pager_serial = get_ward_pager_serial(ward_id)
        if ward_pager_serial:
            response_message = f"{ward_pager_serial}|CH-01|RESP|ACPT|{doctor_id}|{ward_id}"
            send_message(response_message)
            print(f"Acceptance response sent to ward module: {response_message}")

    except sqlite3.Error as err:
        print(f"Database error while updating acceptance response: {err}")
    finally:
        cursor.close()
        conn.close()


def handle_cancellation_response(parts):
    """Handles the cancellation response (CANC)."""
    _, serial_number, _, transaction_id, doctor_id, ward_id = parts

    try:
        conn = sqlite3.connect(DB_PATH)
        cursor = conn.cursor()

        # Update transaction log: Set response = 'canceled'
        cursor.execute("UPDATE log SET response = 'cancel' WHERE transaction_id = ?", (transaction_id,))
        conn.commit()

        # Forward message to ward module
        ward_pager_serial = get_ward_pager_serial(ward_id)
        if ward_pager_serial:
            response_message = f"{ward_pager_serial}|CH-01|RESP|CANC|{doctor_id}|{ward_id}"
            send_message(response_message)
            print(f"Cancellation response sent to ward module: {response_message}")

    except sqlite3.Error as err:
        print(f"Database error while updating cancellation response: {err}")
    finally:
        cursor.close()
        conn.close()


def handle_forward_response(parts):
    """Handles the forward response (FWRD)."""
    _, serial_number, _, transaction_id, doctor_id, ward_id = parts

    try:
        conn = sqlite3.connect(DB_PATH)
        cursor = conn.cursor()

        # Update transaction log: Set response = 'forward'
        cursor.execute("UPDATE log SET response = 'forward' WHERE transaction_id = ?", (transaction_id,))
        conn.commit()

        # Forward message to ward module
        ward_pager_serial = get_ward_pager_serial(ward_id)
        if ward_pager_serial:
            response_message = f"{ward_pager_serial}|CH-01|RESP|FWRD|{doctor_id}|{ward_id}"
            send_message(response_message)
            print(f"Forward response sent to ward module: {response_message}")

    except sqlite3.Error as err:
        print(f"Database error while updating forward response: {err}")
    finally:
        cursor.close()
        conn.close()

def handle_not_answered_response(parts):
    """Handles the not answered response (NANS)."""
    _, serial_number, _, transaction_id, doctor_id, ward_id = parts

    try:
        conn = sqlite3.connect(DB_PATH)
        cursor = conn.cursor()

        # Update transaction log: Set response = 'not_answered'
        cursor.execute("UPDATE log SET response = 'not_answered' WHERE transaction_id = ?", (transaction_id,))
        conn.commit()

        # Forward message to ward module
        ward_pager_serial = get_ward_pager_serial(ward_id)
        if ward_pager_serial:
            response_message = f"{ward_pager_serial}|CH-01|RESP|NANS|{doctor_id}|{ward_id}"
            send_message(response_message)
            print(f"Not Answered response sent to ward module: {response_message}")

    except sqlite3.Error as err:
        print(f"Database error while updating not answered response: {err}")
    finally:
        cursor.close()
        conn.close()


def get_ward_pager_serial(ward_id):
    """Retrieve the pager serial number assigned to a specific ward."""
    try:
        conn = sqlite3.connect(DB_PATH)
        cursor = conn.cursor()
        cursor.execute("SELECT assigned_pager_serial_number FROM ward WHERE ward_number = ?", (ward_id,))
        result = cursor.fetchone()
        cursor.close()
        conn.close()
        return result[0] if result else None  # Returns the pager serial number or None if not found
    except sqlite3.Error as err:
        print(f"Database error: {err}")
        return None


def handle_doctor_login(parts):
    """Handles doctor login by updating doctor status and linking to a pager."""
    _, serial_number, _, doctor_id, *_ = parts  # Extract relevant parts

    try:
        conn = sqlite3.connect(DB_PATH)
        cursor = conn.cursor()

        # Check if doctor exists
        cursor.execute("SELECT doctor_number FROM doctor WHERE doctor_number = ?", (doctor_id,))
        doctor_record = cursor.fetchone()

        if not doctor_record:
            print(f"Doctor {doctor_id} not found in the database.")
            return

        # Update doctor table: Set on_duty = 'yes'
        cursor.execute("UPDATE doctor SET on_duty = 'yes' WHERE doctor_number = ?", (doctor_id,))

        # Check if doctor already exists in doctor_module
        cursor.execute("SELECT * FROM doctor_module WHERE doctor_id = ?", (doctor_id,))
        existing_module = cursor.fetchone()

        current_time = get_current_datetime()

        if existing_module:
            # Update existing record
            cursor.execute("""
                UPDATE doctor_module 
                SET pager_serial_number = ?, logged_datetime = ?, last_sync_datetime = ?
                WHERE doctor_id = ?
            """, (serial_number, current_time, current_time, doctor_id))
        else:
            # Insert new record
            cursor.execute("""
                INSERT INTO doctor_module (doctor_id, pager_serial_number, logged_datetime, last_sync_datetime) 
                VALUES (?, ?, ?, ?)
            """, (doctor_id, serial_number, current_time, current_time))

        conn.commit()
        print(f"Doctor {doctor_id} successfully logged in with pager {serial_number}.")

    except sqlite3.Error as err:
        print(f"Database error while updating doctor login: {err}")
    finally:
        cursor.close()
        conn.close()


def update_sync_time(table, serial_number):
    """Update last_sync_datetime for the pager in the respective table."""
    try:
        conn = sqlite3.connect(DB_PATH)
        cursor = conn.cursor()
        cursor.execute(f"UPDATE {table} SET last_sync_datetime = ? WHERE pager_serial_number = ?",
                       (get_current_datetime(), serial_number))
        conn.commit()
        cursor.close()
        conn.close()
    except sqlite3.Error as err:
        print(f"Database error while updating sync time: {err}")


def get_pager_type(serial_number):
    try:
        conn = sqlite3.connect(DB_PATH)
        cursor = conn.cursor()
        cursor.execute("SELECT type FROM pager_module WHERE serial_number = ?", (serial_number,))
        result = cursor.fetchone()
        cursor.close()
        conn.close()
        return result[0] if result else None
    except sqlite3.Error as err:
        print(f"Database error: {err}")
        return None


def get_ward_number(serial_number):
    try:
        conn = sqlite3.connect(DB_PATH)
        cursor = conn.cursor()
        cursor.execute("SELECT ward_number FROM ward WHERE assigned_pager_serial_number = ?", (serial_number,))
        result = cursor.fetchone()
        cursor.close()
        conn.close()
        return result[0] if result else "Unknown"
    except sqlite3.Error as err:
        print(f"Database error: {err}")
        return "Unknown"


def get_available_doctors():
    try:
        conn = sqlite3.connect(DB_PATH)
        cursor = conn.cursor()
        cursor.execute("SELECT doctor_number FROM doctor WHERE availability = 'yes'")
        result = cursor.fetchall()
        cursor.close()
        conn.close()
        return ",".join([row[0] for row in result]) if result else "None"
    except sqlite3.Error as err:
        print(f"Error: {err}")
        return "None"

def is_doctor_on_duty(doctor_id):
    """Check if a doctor is available and on duty."""
    try:
        conn = sqlite3.connect(DB_PATH)
        cursor = conn.cursor()
        cursor.execute("SELECT COUNT(*) FROM doctor WHERE doctor_number = ? AND availability = 'yes' AND on_duty = 'yes'", (doctor_id,))
        result = cursor.fetchone()[0]
        cursor.close()
        conn.close()
        return result > 0  # Returns True if doctor is available and on duty, otherwise False
    except sqlite3.Error as err:
        print(f"Database error: {err}")
        return False

def get_doctor_pager_serial(doctor_id):
    """Retrieve the pager serial number assigned to a specific doctor."""
    try:
        conn = sqlite3.connect(DB_PATH)
        cursor = conn.cursor()
        cursor.execute("SELECT pager_serial_number FROM doctor_module WHERE doctor_id = ?", (doctor_id,))
        result = cursor.fetchone()
        cursor.close()
        conn.close()
        return result[0] if result else None  # Returns the pager serial number or None if not found
    except sqlite3.Error as err:
        print(f"Database error: {err}")
        return None

def get_available_duty_doctors():
    try:
        conn = sqlite3.connect(DB_PATH)
        cursor = conn.cursor()
        cursor.execute("SELECT doctor_number FROM doctor WHERE availability = 'yes' AND on_duty = 'yes'")
        result = cursor.fetchall()
        cursor.close()
        conn.close()
        return ",".join([row[0] for row in result]) if result else "None"
    except sqlite3.Error as err:
        print(f"Error: {err}")
        return "None"


def get_current_datetime():
    now = datetime.now()
    return now.strftime("%H:%M:%S %d/%m/%Y")

def handle_sync_message(serial_number, pager_type, central_hub_id):
    """Handle module synchronization messages using the existing working logic."""
    time_date = get_current_datetime()

    if pager_type == "Ward":  # Ward Module Sync
        ward_number = get_ward_number(serial_number)
        on_duty_doctors = get_available_duty_doctors()
        response_message = f"{serial_number}|{central_hub_id}|SYNCW|{ward_number}|{time_date}|{on_duty_doctors}"
        update_sync_time('ward_module', serial_number)
        insert_ward_sync_log(ward_number, serial_number, time_date)  # New function call

    elif pager_type == "Doctor":  # Doctor Module Sync
        available_doctors = get_available_doctors()
        response_message = f"{serial_number}|{central_hub_id}|SYNCD|{time_date}|NA|{available_doctors}"
        update_sync_time('doctor_module', serial_number)

    elif pager_type == "Generic":  # Generic Module Sync
        response_message = f"{serial_number}|{central_hub_id}|SYNCG|{time_date}|NA|NA"

    else:
        print(f"Unknown SYNC message type for pager: {serial_number}")
        return

    print(f"Sending SYNC response: {response_message}")
    send_message(response_message)

def insert_ward_sync_log(ward_id, serial_number, sync_time):
    """Insert or update ward sync log in the ward_module table."""
    try:
        conn = sqlite3.connect(DB_PATH)
        cursor = conn.cursor()

        # Check if the record already exists
        cursor.execute("SELECT * FROM ward_module WHERE ward_id = ? AND pager_serial_number = ?", (ward_id, serial_number))
        existing_record = cursor.fetchone()

        if existing_record:
            # Update last_sync_datetime if record exists
            cursor.execute("UPDATE ward_module SET last_sync_datetime = ? WHERE ward_id = ? AND pager_serial_number = ?",
                           (sync_time, ward_id, serial_number))
        else:
            # Insert new record if not exists
            cursor.execute("INSERT INTO ward_module (ward_id, pager_serial_number, logged_datetime, last_sync_datetime) VALUES (?, ?, ?, ?)",
                           (ward_id, serial_number, sync_time, sync_time))

        conn.commit()
    except sqlite3.Error as err:
        print(f"Database error while inserting ward sync log: {err}")
    finally:
        cursor.close()
        conn.close()

        
def handle_ward_alert(parts, serial_number):
    """Process a ward alert (WALT) message."""
    _, _, _, ward_number, selected_doctor_id, _ = parts

    # Ensure Pager Serial Matches Ward Number
    actual_ward_number = get_ward_number(serial_number)
    if actual_ward_number != ward_number:
        print(f"Mismatch: Pager {serial_number} is not assigned to Ward {ward_number}.")
        return

    # Ensure Selected Doctor is On Duty
    if not is_doctor_on_duty(selected_doctor_id):
        print(f"Selected doctor {selected_doctor_id} is not on duty.")
        return

    # Generate Transaction ID
    transaction_id = str(uuid.uuid4())[:8].upper()

    # Get Pager Serial Number for Selected Doctor
    doctor_pager_serial = get_doctor_pager_serial(selected_doctor_id)
    if not doctor_pager_serial:
        print(f"Doctor {selected_doctor_id} does not have a registered pager.")
        return

    # Get On-Duty Doctor List
    on_duty_doctors = get_available_duty_doctors()

    # Remove the selected doctor from the on-duty list
    on_duty_doctors_list = on_duty_doctors.split(",")
    if selected_doctor_id in on_duty_doctors_list:
        on_duty_doctors_list.remove(selected_doctor_id)

    # Join the remaining doctors back into a string
    updated_on_duty_doctors = ",".join(on_duty_doctors_list)

    # Send Message to Doctor Module
    response_message = f"{doctor_pager_serial}|CH-01|{selected_doctor_id}|{transaction_id}|{ward_number}|{updated_on_duty_doctors}"
    print(f"Sending to Doctor: {response_message}")
    send_message(response_message)

    # Log the Transaction in Database
    log_transaction(transaction_id, serial_number, ward_number, doctor_pager_serial, selected_doctor_id, "ward_alert", "fail", "not_answered")


def log_transaction(transaction_id, sender_serial, sender_id, receiver_serial, receiver_id, alert_type, delivered, response):
    """Logs a transaction into the database."""
    try:
        conn = sqlite3.connect(DB_PATH)
        cursor = conn.cursor()

        timestamp = get_current_datetime()
        query = """
            INSERT INTO log (transaction_id, timestamp, sender_id, sender_serial, receiver_id, receiver_serial, alert_type, delivered, response)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        """
        cursor.execute(query, (transaction_id, timestamp, sender_id, sender_serial, receiver_id, receiver_serial, alert_type, delivered, response))

        conn.commit()
        cursor.close()
        conn.close()
        print("Transaction logged successfully.")

    except sqlite3.Error as err:
        print(f"Database error while logging transaction: {err}")

if __name__ == "__main__":
    GPIO.setmode(GPIO.BCM)
    GPIO.setup(DIO0Pin, GPIO.IN, pull_up_down=GPIO.PUD_DOWN)
    GPIO.add_event_detect(DIO0Pin, GPIO.RISING, callback=receive_message)

    if lora.powerUP():
        print("LoRa Central Hub started successfully. Waiting for messages...")
    else:
        print("Failed to start LoRa. Exiting...")
        exit(1)

    try:
        while True:
            time.sleep(1)
    except KeyboardInterrupt:
        print("Central hub operation interrupted. Exiting...")
    finally:
        GPIO.cleanup()
