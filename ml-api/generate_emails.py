#!/usr/bin/env python3
# generate_emails.py
# Generates synthetic .eml files for phishing and safe categories in two languages (English + Malay)

import os
import random
import datetime
from email.message import EmailMessage

OUT_DIR = "emails_dataset"
PHISH_DIR = os.path.join(OUT_DIR, "phishing")
SAFE_DIR  = os.path.join(OUT_DIR, "safe")

NUM_PHISH = 500
NUM_SAFE  = 500

random.seed(42)

# Generic lists
first_names = ["Alex","Aisha","Brian","Chen","Dewi","Ethan","Farah","Hafiz","Ivy","Jamal"]
domains = ["example.com","bank-secure.com","parcel-track.net","notify-payments.com","trusted-service.org","mailer.example"]
bank_names = ["BankSecure","GlobalBank","MetroBank","SafeTrust Bank"]
shops = ["ShopEasy","UrbanStore","MegaMall","QuickBuy"]
couriers = ["FastShip","ParcelX","ShipQuick"]

# English templates (phishing)
phish_en = [
    ("Important: Reset your {bank} password",
     "{bank} <security@{domain}>",
     "Dear {name},\n\nWe detected suspicious activity on your account. Please reset your password immediately using the link below to avoid suspension:\n\n{link}\n\nIf you did not request this, contact us immediately.\n\nRegards,\n{bank} Security Team"),
    ("Unpaid Invoice #{num} - Immediate Action Required",
     "Billing <billing@{domain}>",
     "Hello {name},\n\nOur records show an outstanding invoice #{num}. Click to view and pay now:\n\n{link}\n\nThank you."),
    ("Delivery Exception for Tracking {tracking}",
     "Courier <support@{domain}>",
     "Hi {name},\n\nWe couldn't deliver your package. Please confirm address and pay customs fee here:\n\n{link}\n\nTracking: {tracking}\n\nRegards,\n{courier}"),
]

# Malay templates (phishing)
phish_my = [
    ("Penting: Reset kata laluan {bank} anda",
     "{bank} <security@{domain}>",
     "Tuan/Puan {name},\n\nKami mengesan aktiviti mencurigakan pada akaun anda. Sila tetapkan semula kata laluan segera melalui pautan berikut untuk mengelakkan penggantungan:\n\n{link}\n\nJika anda tidak membuat permintaan ini, hubungi kami segera.\n\nTerima kasih,\nPasukan Keselamatan {bank}"),
    ("Invois Belum Dibayar #{num} - Tindakan Segera Diperlukan",
     "Bil <billing@{domain}>",
     "Hai {name},\n\nRekod kami menunjukkan invois #{num} belum dibayar. Sila semak dan bayar melalui pautan:\n\n{link}\n\nTerima kasih."),
    ("Masalah Penghantaran untuk Penjejakan {tracking}",
     "Kurier <support@{domain}>",
     "Salam {name},\n\nKami tidak dapat menghantar pakej anda. Sila sahkan alamat dan bayaran kastam di sini:\n\n{link}\n\nPenjejakan: {tracking}\n\nSalam,\n{courier}"),
]

# English safe templates
safe_en = [
    ("Your {shop} order #{num} has shipped",
     "Orders <orders@{domain}>",
     "Hi {name},\n\nGood news — your order #{num} has shipped. Estimated delivery: {date}.\nTrack: {link}\n\nThanks for shopping with {shop}!"),
    ("Receipt for your payment of {amount}",
     "Billing <receipt@{domain}>",
     "Hi {name},\n\nThanks for your payment of {amount}. Attached is your receipt.\n\nIf you have questions, reply to this email."),
    ("Support Ticket #{num} - We are on it",
     "Support <support@{domain}>",
     "Hi {name},\n\nWe received ticket #{num} and will reply within 24 hours.\n\nRegards,\nSupport Team"),
]

# Malay safe templates
safe_my = [
    ("Pesanan {shop} anda #{num} telah dihantar",
     "Pesanan <orders@{domain}>",
     "Hai {name},\n\nBerita baik — pesanan #{num} anda telah dihantar. Anggaran penghantaran: {date}.\nJejak: {link}\n\nTerima kasih kerana berbelanja di {shop}!"),
    ("Resit pembayaran anda sebanyak {amount}",
     "Bil <receipt@{domain}>",
     "Hai {name},\n\nTerima kasih kerana membuat pembayaran sebanyak {amount}. Resit dilampirkan.\n\nJika ada pertanyaan, balas e-mel ini."),
    ("Tiket Sokongan #{num} - Kami sedang mengendalikannya",
     "Sokongan <support@{domain}>",
     "Hai {name},\n\nKami telah menerima tiket #{num} dan akan membalas dalam masa 24 jam.\n\nTerima kasih,\nPasukan Sokongan"),
]

def random_link(domain_hint=None):
    sub = random.choice(["click","secure","verify","track","action","confirm","link"])
    host = random.choice(domains) if domain_hint is None else domain_hint
    tld = random.choice([".com",".net",".org",".info"])
    return f"https://{sub}.{host}{tld}/?id={random.randint(100000,999999)}"

def make_message(subject, from_header, body_text):
    msg = EmailMessage()
    msg["From"] = from_header
    msg["To"] = "user@example.edu"
    msg["Subject"] = subject
    msg["Date"] = datetime.datetime.now().strftime("%a, %d %b %Y %H:%M:%S %z")
    msg.set_content(body_text)
    return msg

def ensure_dirs():
    os.makedirs(PHISH_DIR, exist_ok=True)
    os.makedirs(SAFE_DIR, exist_ok=True)

def gen_phishing(n):
    half = n // 2  # half Malay, half English (approx)
    i = 1
    # English phishing
    for _ in range(half):
        tpl = random.choice(phish_en)
        subject_tpl, from_tpl, body_tpl = tpl
        bank = random.choice(bank_names)
        courier = random.choice(couriers)
        domain = random.choice(domains)
        name = random.choice(first_names)
        subject = subject_tpl.format(bank=bank, courier=courier, tracking=f"TRK{random.randint(1000000,9999999)}", num=random.randint(1000,9999))
        from_header = from_tpl.format(domain=domain, bank=bank, courier=courier)
        body = body_tpl.format(name=name, bank=bank, courier=courier, domain=domain, num=random.randint(1000,9999), link=random_link(domain_hint=domain), tracking=f"TRK{random.randint(1000000,9999999)}", amount=f"MYR {random.randint(10,2000)}")
        msg = make_message(subject, from_header, body)
        filename = os.path.join(PHISH_DIR, f"phishing_{i:04d}.eml")
        with open(filename, "wb") as f:
            f.write(msg.as_bytes(policy=msg.policy))
        i += 1

    # Malay phishing
    for _ in range(n - half):
        tpl = random.choice(phish_my)
        subject_tpl, from_tpl, body_tpl = tpl
        bank = random.choice(bank_names)
        courier = random.choice(couriers)
        domain = random.choice(domains)
        name = random.choice(first_names)
        subject = subject_tpl.format(bank=bank, courier=courier, tracking=f"TRK{random.randint(1000000,9999999)}", num=random.randint(1000,9999))
        from_header = from_tpl.format(domain=domain, bank=bank, courier=courier)
        body = body_tpl.format(name=name, bank=bank, courier=courier, domain=domain, num=random.randint(1000,9999), link=random_link(domain_hint=domain), tracking=f"TRK{random.randint(1000000,9999999)}", amount=f"MYR {random.randint(10,2000)}")
        msg = make_message(subject, from_header, body)
        filename = os.path.join(PHISH_DIR, f"phishing_{i:04d}.eml")
        with open(filename, "wb") as f:
            f.write(msg.as_bytes(policy=msg.policy))
        i += 1
    print(f"Generated {n} phishing emails in {PHISH_DIR}")

def gen_safe(n):
    half = n // 2
    i = 1
    # English safe
    for _ in range(half):
        tpl = random.choice(safe_en)
        subject_tpl, from_tpl, body_tpl = tpl
        shop = random.choice(shops)
        domain = random.choice(domains)
        name = random.choice(first_names)
        month = random.choice(["January","February","March","April","May","June","July","August","September","October","November","December"])
        subject = subject_tpl.format(shop=shop, num=random.randint(1000,9999), amount=f"MYR {random.randint(5,500)}", month=month, date=(datetime.date.today()+datetime.timedelta(days=random.randint(1,10))).isoformat(), airline=random.choice(["AirAsia","MalaysiaAir","FlyHigh"]), flight=f"{random.choice(['AK','MH','MY'])}{random.randint(100,999)}", date_time=(datetime.datetime.now()+datetime.timedelta(days=random.randint(1,30))).strftime("%Y-%m-%d %H:%M"))
        from_header = from_tpl.format(domain=domain, shop=shop)
        body = body_tpl.format(name=name, shop=shop, domain=domain, amount=f"MYR {random.randint(5,500)}", num=random.randint(1000,9999), date=(datetime.date.today()+datetime.timedelta(days=random.randint(1,10))).isoformat(), link=random_link(domain_hint=domain), month=month, airline=random.choice(["AirAsia","MalaysiaAir","FlyHigh"]), flight=f"{random.choice(['AK','MH','MY'])}{random.randint(100,999)}", date_time=(datetime.datetime.now()+datetime.timedelta(days=random.randint(1,30))).strftime("%Y-%m-%d %H:%M"))
        msg = make_message(subject, from_header, body)
        filename = os.path.join(SAFE_DIR, f"safe_{i:04d}.eml")
        with open(filename, "wb") as f:
            f.write(msg.as_bytes(policy=msg.policy))
        i += 1

    # Malay safe
    for _ in range(n - half):
        tpl = random.choice(safe_my)
        subject_tpl, from_tpl, body_tpl = tpl
        shop = random.choice(shops)
        domain = random.choice(domains)
        name = random.choice(first_names)
        month = random.choice(["Januari","Februari","Mac","April","Mei","Jun","Julai","Ogos","September","Oktober","November","Disember"])
        subject = subject_tpl.format(shop=shop, num=random.randint(1000,9999), amount=f"MYR {random.randint(5,500)}", month=month, date=(datetime.date.today()+datetime.timedelta(days=random.randint(1,10))).isoformat())
        from_header = from_tpl.format(domain=domain, shop=shop)
        body = body_tpl.format(name=name, shop=shop, domain=domain, amount=f"MYR {random.randint(5,500)}", num=random.randint(1000,9999), date=(datetime.date.today()+datetime.timedelta(days=random.randint(1,10))).isoformat(), link=random_link(domain_hint=domain), month=month)
        msg = make_message(subject, from_header, body)
        filename = os.path.join(SAFE_DIR, f"safe_{i:04d}.eml")
        with open(filename, "wb") as f:
            f.write(msg.as_bytes(policy=msg.policy))
        i += 1
    print(f"Generated {n} safe emails in {SAFE_DIR}")

def main():
    ensure_dirs()
    gen_phishing(NUM_PHISH)
    gen_safe(NUM_SAFE)
    print("Done. You can now run build_dataset.py to create email_dataset.csv")

if __name__ == "__main__":
    main()
