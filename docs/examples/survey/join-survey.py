#!/usr/bin/env python3
"""Match the two handbook survey exports without silently losing starts."""
import argparse
import csv
from collections import Counter
from pathlib import Path


def load(path, required):
    with Path(path).open(encoding="utf-8-sig", newline="") as source:
        reader = csv.DictReader(source, delimiter=";")
        if not set(required).issubset(reader.fieldnames or []):
            raise ValueError(f"{path}: missing columns; expected {', '.join(required)}")
        rows = list(reader)
    for row in rows:
        if row.get("Status") == "Status":
            raise ValueError(f"{path}: repeated header; separate form layouts first")
        address = (row.get("youremail*") or "").strip()
        if not address or "@" not in address:
            raise ValueError(f"{path}: empty or invalid matching address")
        row["youremail*"] = address
    duplicates = [address for address, count in Counter(
        row["youremail*"] for row in rows
    ).items() if count > 1]
    if duplicates:
        raise ValueError(f"{path}: repeated addresses; review before joining")
    return rows


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("starts", help="workshopchoice CSV export")
    parser.add_argument("finishes", help="workshopformat CSV export")
    parser.add_argument("output", help="new joined CSV (must not already exist)")
    args = parser.parse_args()
    starts = load(args.starts, ["youremail*", "topic*"])
    finishes = load(args.finishes, ["youremail*", "firstname*", "attendance*"])
    by_address = {row["youremail*"]: row for row in finishes}
    started = {row["youremail*"] for row in starts}
    if set(by_address) - started:
        raise ValueError("A finish has no matching start; review the exports")
    with Path(args.output).open("x", encoding="utf-8-sig", newline="") as target:
        writer = csv.writer(target, delimiter=";")
        writer.writerow(["Address", "Workshop", "First name", "Attendance", "Complete"])
        for start in starts:
            finish = by_address.get(start["youremail*"])
            writer.writerow([
                start["youremail*"], start["topic*"],
                finish["firstname*"] if finish else "",
                finish["attendance*"] if finish else "",
                "yes" if finish else "no",
            ])
    print(f"{len(starts)} starts; {len(finishes)} finishes; "
          f"{len(starts) - len(finishes)} incomplete")


if __name__ == "__main__":
    main()
