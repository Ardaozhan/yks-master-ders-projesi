"""Prepare and score local S7 worksheets. Never connect to the student database."""
import argparse
import csv
from datetime import date, timedelta
from decimal import Decimal
from pathlib import Path
import re
import secrets
from statistics import median

ROOT = Path(__file__).resolve().parents[1]
TEMPLATES = ROOT / "docs" / "redesign"
TASKS = "task-observations.csv"
PILOT = "pilot-observations.csv"
NAMES = {"A": "Soru kaydı", "B": "Video bulma", "C": "Düzeltme",
         "D": "Denemeden tekrar", "E": "Haftalık yorum"}
ERRORS = {"", "navigation", "input", "interpretation", "technical", "data", "other"}
OUTCOMES = {"", "unmeasured", "independent", "assisted", "failed"}


def private_path(folder):
    path = folder.resolve()
    if path == ROOT or ROOT in path.parents:
        raise ValueError("Gözlemler için proje dışında bir klasör seç.")
    return path


def init(folder):
    target = private_path(folder)
    target.mkdir(parents=True, exist_ok=False, mode=0o700)
    for filename, prefix, size, tasks in [(TASKS, "T", 5, NAMES), (PILOT, "P", 12, [None])]:
        with (TEMPLATES / filename).open(encoding="utf-8-sig", newline="") as src:
            header = next(csv.reader(src))
        with (target / filename).open("x", encoding="utf-8-sig", newline="") as dest:
            writer = csv.DictWriter(dest, header, delimiter=";")
            writer.writeheader()
            codes = set()
            while len(codes) < size:
                code = prefix + "-" + secrets.token_hex(4).upper()
                if code in codes:
                    continue
                codes.add(code)
                for task in tasks:
                    row = {"participant_code": code}
                    if task:
                        row["task"] = task
                    writer.writerow(row)


def read_sheet(folder, filename, size):
    with (TEMPLATES / filename).open(encoding="utf-8-sig", newline="") as src:
        header = next(csv.reader(src))
    with (folder / filename).open(encoding="utf-8-sig", newline="") as src:
        delimiter = ";" if ";" in src.readline() else ","
        src.seek(0)
        reader = csv.DictReader(src, delimiter=delimiter, strict=True)
        if reader.fieldnames != header:
            raise ValueError(f"{filename} sütunları şablonla eşleşmiyor.")
        rows = []
        for row in reader:
            if None in row or None in row.values() or len(rows) == size:
                raise ValueError(f"{filename} satır veya sütun sayısını kontrol et.")
            rows.append({k: v.strip() for k, v in row.items()})
    if len(rows) != size:
        raise ValueError(f"{filename} için {size} veri satırı gerekli.")
    return rows


def seconds(value, line):
    if not value:
        return None
    if not re.fullmatch(r"[0-9]{1,6}([.,][0-9]{1,3})?", value):
        raise ValueError(f"Görev tablosunun {line}. satırında saniye biçimini kontrol et.")
    number = Decimal(value.replace(",", "."))
    if not 0 < number <= 86400:
        raise ValueError(f"Görev tablosunun {line}. satırında süre geçersiz.")
    return number


def timing(label, times):
    value = str(median(times)).replace(".", ",") + " sn" if len(times) == 5 else "ölçüm eksik"
    return f"A ortancası ({label}) {value}"


def score_tasks(rows):
    seen, app, baseline = set(), [], []
    success = dict.fromkeys(NAMES, 0)
    observed = dict.fromkeys(NAMES, 0)
    missing = critical = 0
    for line, row in enumerate(rows, 2):
        code, task = row["participant_code"], row["task"]
        outcome, error = row["outcome"], row["critical_data_error"]
        if (not re.fullmatch(r"T-[A-F0-9]{8}", code) or task not in NAMES or (code, task) in seen
                or outcome not in OUTCOMES or row["error_class"] not in ERRORS or error not in ("", "0", "1")):
            raise ValueError(f"Görev tablosunun {line}. satırında kod, görev veya sınıflandırma hatalı.")
        seen.add((code, task))
        old = seconds(row["baseline_seconds"], line)
        new = seconds(row["app_seconds"], line)
        measured = outcome not in ("", "unmeasured")
        missing += not measured or not error or old is None or new is None
        critical += error == "1"
        observed[task] += measured
        success[task] += outcome == "independent"
        if task == "A" and measured:
            if new is not None:
                app.append(new)
            if old is not None:
                baseline.append(old)
    if len({code for code, _ in seen}) != 5 or len(seen) != 25:
        raise ValueError("Beş kodun her birinde A–E görevleri birer kez yer almalı.")
    passed = not missing and not critical and min(success.values()) >= 4 and median(app) <= 20
    report = []
    for task, name in NAMES.items():
        count = f"{success[task]}/5 bağımsız" if observed[task] else "ölçülmedi"
        report.append(f"{task} {name} · {count}")
    report += [timing("eski yöntem", baseline), timing("uygulama", app),
               f"Eksik görev {missing}/25 · Kritik hata işaretli görev {critical}"]
    return report, passed


def score_pilot(rows, start, today):
    codes = set()
    both = review = result = withdrawn = missing = critical = 0
    for line, row in enumerate(rows, 2):
        code = row["participant_code"]
        if (not re.fullmatch(r"P-[A-F0-9]{8}", code) or code in codes
                or any(v not in ("", "0", "1") for k, v in row.items() if k != "participant_code")):
            raise ValueError(f"Pilot tablosunun {line}. satırında kod veya gösterge hatalı.")
        codes.add(code)
        critical += row["critical_data_error"] == "1"
        if row["withdrawn"] == "1":
            withdrawn += 1
            continue
        if row["new_result_after_review"] == "1" and row["review_from_exam"] != "1":
            raise ValueError(f"Pilot tablosunun {line}. satırında yeni sonuç için bağlı tekrar bulunmuyor.")
        if "" in row.values():
            missing += 1
            continue
        both += row["week_1_record"] == row["week_2_record"] == "1"
        review += row["review_from_exam"] == "1"
        result += row["new_result_after_review"] == "1"
    if len(codes) != 12:
        raise ValueError("Pilot için 12 ayrı kod gerekli.")
    window = "Başlangıç tarihi girilmedi"
    finished = False
    if start:
        end = start + timedelta(days=13)
        finished = today > end
        window = f"{start} – {end} · " + ("14 gün tamamlandı" if finished else "14 gün dolmadı")
    counts = (f"Her iki haftada kayıt {both}/12 · Denemeden tekrar {review}/12 · "
              f"Aynı soruda yeni sonuç {result}/12")
    report = [window, counts if missing + withdrawn < 12 else "Pilot sonuçları ölçülmedi",
              f"Eksik gözlem {missing} · Ayrılan {withdrawn} · Kritik hata işaretli katılımcı {critical}"]
    passed = finished and not (missing or withdrawn or critical) and both >= 8 and review >= 6 and result >= 4
    return report, passed


def report(folder, start=None):
    path = private_path(folder)
    tasks, ready = score_tasks(read_sheet(path, TASKS, 25))
    pilot, complete = score_pilot(read_sheet(path, PILOT, 12), start, date.today())
    def status(ok):
        return "Sayısal eşikler sağlandı" if ok else "Kabul açık"

    return "\n".join(["GÖREVLER · " + status(ready), *tasks, "",
                      "PİLOT · " + status(ready and complete), *pilot, "",
                      "Bu hesaplama öğrenci kabulünü otomatik onaylamaz."])


def main():
    parser = argparse.ArgumentParser(description="Yerel S7 gözlem tabloları")
    commands = parser.add_subparsers(dest="command", required=True)
    for name in ("init", "report"):
        command = commands.add_parser(name)
        command.add_argument("folder", type=Path)
        if name == "report":
            command.add_argument("--start", type=date.fromisoformat, metavar="YYYY-MM-DD")
    args = parser.parse_args()
    try:
        if args.command == "init":
            init(args.folder)
            print("Boş tablolar oluşturuldu. Pilot başlatılmadı.")
        else:
            print(report(args.folder, args.start))
    except FileExistsError:
        parser.error("Klasör zaten var. Mevcut gözlemlerin üzerine yazılmadı.")
    except (OSError, UnicodeError, csv.Error, OverflowError):
        parser.error("Klasör, UTF-8 CSV biçimi ve tarih aralığını kontrol et.")
    except ValueError as error:
        parser.error(str(error))


if __name__ == "__main__":
    main()
