"""Synthetic boundaries for the local scoring tool."""
from datetime import date, timedelta
from pathlib import Path
from tempfile import TemporaryDirectory
import unittest

import pilot


class PilotTest(unittest.TestCase):
    def setUp(self):
        temp = TemporaryDirectory()
        self.addCleanup(temp.cleanup)
        self.folder = Path(temp.name) / "sample"
        pilot.init(self.folder)
        self.tasks = pilot.read_sheet(self.folder, pilot.TASKS, 25)
        self.cohort = pilot.read_sheet(self.folder, pilot.PILOT, 12)
        for i, row in enumerate(self.tasks):
            row.update(outcome="independent" if i < 20 else "assisted",
                       baseline_seconds="29,5", app_seconds=str(18 + i // 5), critical_data_error="0")
        for i, row in enumerate(self.cohort):
            row.update(week_1_record=str(int(i < 9)), week_2_record=str(int(i < 8)),
                       review_from_exam=str(int(i < 6)), new_result_after_review=str(int(i < 4)),
                       withdrawn="0", critical_data_error="0")
        self.start = date(2026, 2, 20)

    def pilot_pass(self, days=14):
        return pilot.score_pilot(self.cohort, self.start, self.start + timedelta(days=days))[1]

    def test_private_empty_report(self):
        text = pilot.report(self.folder)
        self.assertEqual(text.count("Kabul açık"), 2)
        self.assertNotIn("0/5 bağımsız", text)
        self.assertNotIn("0/12", text)
        self.assertIn("Eksik görev 25/25", text)
        self.assertIn("Eksik gözlem 12", text)
        for row in self.tasks + self.cohort:
            self.assertNotIn(row["participant_code"], text)

    def test_no_overwrite_or_repo(self):
        with self.assertRaises(FileExistsError):
            pilot.init(self.folder)
        with self.assertRaises(ValueError):
            pilot.init(pilot.ROOT / "tools" / "test-data")

    def test_exact_thresholds(self):
        text, approved = pilot.score_tasks(self.tasks)
        self.assertTrue(approved)
        self.assertIn("A ortancası (eski yöntem) 29,5 sn", text)
        self.assertTrue(self.pilot_pass())
        self.tasks[10]["app_seconds"] = "20,001"
        self.assertFalse(pilot.score_tasks(self.tasks)[1])

    def test_each_task_counts_separately(self):
        for index in range(5):
            self.tasks[index]["outcome"] = "failed"
            self.assertFalse(pilot.score_tasks(self.tasks)[1])
            self.tasks[index]["outcome"] = "independent"

    def test_missing_and_critical(self):
        for key, value in [("app_seconds", ""), ("baseline_seconds", ""), ("outcome", "unmeasured"),
                           ("critical_data_error", ""), ("critical_data_error", "1")]:
            row = self.tasks[-1]
            old, row[key] = row[key], value
            self.assertFalse(pilot.score_tasks(self.tasks)[1])
            row[key] = old
        for key, value in [("withdrawn", "1"), ("week_2_record", ""), ("critical_data_error", "1")]:
            row = self.cohort[-1]
            old, row[key] = row[key], value
            self.assertFalse(self.pilot_pass())
            row[key] = old

    def test_invalid_input(self):
        for value in ["-1", "0", "nan", "inf", "secret", "2e-6"]:
            self.tasks[0]["app_seconds"] = value
            with self.assertRaises(ValueError) as error:
                pilot.score_tasks(self.tasks)
            self.assertNotIn("secret", str(error.exception))
        self.cohort[0]["withdrawn"] = "maybe"
        with self.assertRaises(ValueError):
            self.pilot_pass()

    def test_duplicate_or_inconsistent_rows(self):
        self.tasks[0] = self.tasks[1]
        with self.assertRaises(ValueError):
            pilot.score_tasks(self.tasks)
        self.cohort[1]["review_from_exam"] = "0"
        with self.assertRaises(ValueError):
            self.pilot_pass()
        self.cohort[1] = self.cohort[0]
        with self.assertRaises(ValueError):
            self.pilot_pass()

    def test_same_person_both_weeks(self):
        self.cohort[0]["week_2_record"] = "0"
        self.cohort[9]["week_2_record"] = "1"
        self.assertFalse(self.pilot_pass())

    def test_linked_review_thresholds(self):
        self.cohort[5]["review_from_exam"] = "0"
        self.assertFalse(self.pilot_pass())
        self.cohort[5]["review_from_exam"] = "1"
        self.cohort[3]["new_result_after_review"] = "0"
        self.assertFalse(self.pilot_pass())

    def test_whole_window_required(self):
        self.assertFalse(self.pilot_pass(13))
        self.assertFalse(pilot.score_pilot(self.cohort, None, self.start)[1])

    def test_csv_shape(self):
        file = self.folder / pilot.PILOT
        file.write_text(file.read_text(encoding="utf-8-sig").replace(";", ","), encoding="utf-8")
        self.assertEqual(len(pilot.read_sheet(self.folder, pilot.PILOT, 12)), 12)
        file.write_text(file.read_text(encoding="utf-8") + "extra\n", encoding="utf-8")
        with self.assertRaises(ValueError):
            pilot.report(self.folder)
