#!/usr/bin/env python3
"""Calculation engine for Sistem Informasi Pemeringkatan SNBP.

Modul ini murni menghitung (tanpa akses database) sehingga mudah diuji.
PHP mengirim data siswa + nilai dalam bentuk JSON melalui stdin/file,
lalu modul ini mengembalikan hasil rata-rata, predikat, dan peringkat.

Aturan perhitungan (lihat Design.md):
    total_nilai = RATA-RATA seluruh nilai_angka milik siswa
    predikat    = "Lulus" bila total_nilai >= batas (default 75.00)
    peringkat   = urutan total_nilai menurun; nilai sama mendapat peringkat
                  yang sama, diurutkan berdasarkan nama lalu id (tie-break).

Pemakaian:
    python3 core/engine/kalkulasi.py --input data.json --output hasil.json
    cat data.json | python3 core/engine/kalkulasi.py
"""

from __future__ import annotations

import argparse
import json
import sys
from datetime import datetime, timezone
from decimal import Decimal, InvalidOperation, ROUND_HALF_UP

DUA_DESIMAL = Decimal("0.01")
BATAS_DEFAULT = Decimal("75.00")
NILAI_MIN = Decimal("0")
NILAI_MAX = Decimal("100")


class DataTidakValid(ValueError):
    """Dilempar ketika payload dari PHP tidak sesuai kontrak."""


def _desimal(nilai, label: str) -> Decimal:
    try:
        hasil = Decimal(str(nilai))
    except (InvalidOperation, TypeError, ValueError) as exc:
        raise DataTidakValid(f"{label} bukan angka: {nilai!r}") from exc
    if not hasil.is_finite():
        raise DataTidakValid(f"{label} bukan angka berhingga: {nilai!r}")
    return hasil


def hitung_rata_rata(daftar_nilai) -> Decimal:
    """Rata-rata nilai, dibulatkan 2 desimal dengan pembulatan HALF_UP."""
    if not daftar_nilai:
        raise DataTidakValid("Siswa tidak memiliki nilai.")
    total = Decimal("0")
    for item in daftar_nilai:
        angka = _desimal(item.get("nilai_angka") if isinstance(item, dict) else item, "nilai_angka")
        if angka < NILAI_MIN or angka > NILAI_MAX:
            raise DataTidakValid(f"Nilai di luar rentang 0-100: {angka}")
        total += angka
    return (total / Decimal(len(daftar_nilai))).quantize(DUA_DESIMAL, rounding=ROUND_HALF_UP)


def tentukan_predikat(rata_rata: Decimal, batas: Decimal = BATAS_DEFAULT) -> str:
    return "Lulus" if rata_rata >= batas else "Tidak Lulus"


def hitung_ranking(daftar_hasil) -> None:
    """Beri peringkat in-place (competition ranking: 1, 1, 3)."""
    daftar_hasil.sort(key=lambda r: (-r["total_nilai"], r["nama"].casefold(), r["id_siswa"]))
    peringkat_sebelumnya = 0
    total_sebelumnya = None
    for indeks, baris in enumerate(daftar_hasil, start=1):
        if total_sebelumnya is not None and baris["total_nilai"] == total_sebelumnya:
            baris["ranking"] = peringkat_sebelumnya
        else:
            baris["ranking"] = indeks
            peringkat_sebelumnya = indeks
            total_sebelumnya = baris["total_nilai"]


def hitung(payload: dict) -> dict:
    """Hitung seluruh hasil dari payload JSON.

    Payload: {"batas": 75, "siswa": [{"id": ..., "nama": ..., "nilai": [...]}]}
    """
    if not isinstance(payload, dict):
        raise DataTidakValid("Payload harus berupa objek JSON.")
    siswa = payload.get("siswa")
    if not isinstance(siswa, list):
        raise DataTidakValid("Field 'siswa' harus berupa array.")
    batas = _desimal(payload.get("batas", BATAS_DEFAULT), "batas")
    if batas < NILAI_MIN or batas > NILAI_MAX:
        raise DataTidakValid(f"Batas kelulusan di luar rentang 0-100: {batas}")
    batas = batas.quantize(DUA_DESIMAL, rounding=ROUND_HALF_UP)

    hasil = []
    tanpa_nilai = 0
    for baris in siswa:
        if not isinstance(baris, dict):
            raise DataTidakValid("Setiap siswa harus berupa objek.")
        id_siswa = str(baris.get("id", "")).strip()
        nama = str(baris.get("nama", "")).strip()
        if not id_siswa:
            raise DataTidakValid("Setiap siswa wajib memiliki 'id'.")
        daftar_nilai = baris.get("nilai") or []
        if not isinstance(daftar_nilai, list):
            raise DataTidakValid(f"Field 'nilai' untuk {id_siswa} harus berupa array.")
        if not daftar_nilai:
            tanpa_nilai += 1
            continue
        rata_rata = hitung_rata_rata(daftar_nilai)
        hasil.append({
            "id_siswa": id_siswa,
            "nama": nama,
            "total_nilai": rata_rata,
            "predikat": tentukan_predikat(rata_rata, batas),
        })

    hitung_ranking(hasil)
    lulus = sum(1 for row in hasil if row["predikat"] == "Lulus")
    return {
        "ok": True,
        "batas": float(batas),
        "dihitung_pada": datetime.now(timezone.utc).isoformat(),
        "ringkasan": {
            "total_siswa": len(siswa),
            "dihitung": len(hasil),
            "tanpa_nilai": tanpa_nilai,
            "lulus": lulus,
            "tidak_lulus": len(hasil) - lulus,
        },
        "hasil": [
            {
                "id_siswa": row["id_siswa"],
                "total_nilai": float(row["total_nilai"]),
                "predikat": row["predikat"],
                "ranking": row["ranking"],
            }
            for row in hasil
        ],
    }


def baca_payload(path: str | None) -> dict:
    if path and path != "-":
        with open(path, encoding="utf-8") as berkas:
            return json.load(berkas)
    return json.load(sys.stdin)


def tulis_hasil(data: dict, path: str | None, pretty: bool) -> None:
    teks = json.dumps(data, ensure_ascii=False, indent=2 if pretty else None)
    if path and path != "-":
        with open(path, "w", encoding="utf-8") as berkas:
            berkas.write(teks)
            berkas.write("\n")
    else:
        sys.stdout.write(teks + "\n")


def main(argv=None) -> int:
    parser = argparse.ArgumentParser(description="Engine kalkulasi pemeringkatan SNBP")
    parser.add_argument("--input", "-i", help="Berkas JSON masukan (default: stdin)")
    parser.add_argument("--output", "-o", help="Berkas JSON keluaran (default: stdout)")
    parser.add_argument("--batas", type=str, default=None, help="Batas kelulusan (default 75)")
    parser.add_argument("--pretty", action="store_true", help="Keluaran JSON berindentasi")
    args = parser.parse_args(argv)

    try:
        payload = baca_payload(args.input)
        if args.batas is not None:
            payload["batas"] = args.batas
        hasil = hitung(payload)
    except (DataTidakValid, json.JSONDecodeError, OSError) as exc:
        tulis_hasil({"ok": False, "error": str(exc)}, None, False)
        return 1

    tulis_hasil(hasil, args.output, args.pretty)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
