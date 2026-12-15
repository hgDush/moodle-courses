#!/usr/bin/env python3
"""Pilot analysis for GDTD-501 Module 3 (pandas).

Input: the anonymised CSV export of pilot-export.php (gradebook, H5P reports, quiz items, completion).
Answers the three questions of the assignment:
  1. Which items have a correct-answer rate below 30% (too hard / unclear) or above 95% (too easy)?
  2. In which 5E phase do students most often stop?
  3. Average time spent on the module compared with the planned 2-3 h (MOOC) - and the blended group.
Usage: python3 analyse_pilot.py <data_dir> [report.md]
"""
import sys
import pandas as pd

data = sys.argv[1]
out = sys.argv[2] if len(sys.argv) > 2 else None
PHASES = ["1. Introduction", "2. Engage", "3. Explore", "4. Explain", "5. Elaborate", "6. Evaluate", "7. Closing"]
lines = []
say = lines.append

h5p = pd.read_csv(f"{data}/h5p_results.csv")
quiz = pd.read_csv(f"{data}/quiz_items.csv")
comp = pd.read_csv(f"{data}/completion.csv")
acts = pd.read_csv(f"{data}/activities.csv")
grades = pd.read_csv(f"{data}/grades.csv")
badges = pd.read_csv(f"{data}/badges.csv")
n = comp["participant"].nunique()

say("# Pilot analysis - Module 3 (SIMULATED DATA)\n")
say(f"Participants: {n} ({(comp.drop_duplicates('participant')['group'].value_counts().to_dict())})\n")

# ---------------------------------------------------------------- 1. item difficulty
items = pd.concat([
    h5p.loc[~h5p["item"].isin(["Cards viewed", "Portals compared", "Hotspots opened"]), ["activity", "item", "participant", "correct"]],
    quiz.assign(activity="Final test (quiz)").rename(columns={"question": "item"})[["activity", "item", "participant", "correct"]],
])
rate = (items.groupby(["activity", "item"])
        .agg(answers=("correct", "size"), correct_rate=("correct", "mean")).reset_index())
rate["flag"] = pd.cut(rate["correct_rate"], [-0.01, 0.30, 0.95, 1.0], labels=["< 30% (too hard / unclear)", "ok", "> 95% (too easy)"])
say("## 1. Items with a correct-answer rate below 30% or above 95%\n")
flagged = rate[rate["flag"] != "ok"].sort_values("correct_rate")
say(flagged.to_markdown(index=False, floatfmt=".2f") if len(flagged) else "No item outside 30-95%.")
say(f"\n{len(rate)} items analysed; {int((rate['flag'] != 'ok').sum())} flagged. Note: with n = {n}, one answer changes a rate by up to {100 / max(1, rate['answers'].min()):.0f} points.\n")

# ---------------------------------------------------------------- 2. where students stop
must = acts[acts["has_completion"] == 1]
reached = []
for p, g in comp.groupby("participant"):
    grp = g["group"].iloc[0]
    last_complete = None
    for ph in PHASES:
        need = set(must.loc[must["phase"] == ph, "cmid"])
        # group-specific activities: count what this participant completed against the phase's common activities
        done = set(g.loc[g["phase"] == ph, "cmid"])
        common = need - set(must.loc[must["activity"].str.contains(r"\(Blended\)|\(MOOC variant\)|In class:", regex=True), "cmid"])
        if common and common.issubset(done):
            last_complete = ph
        else:
            break
    reached.append({"participant": p, "group": grp, "last_completed_phase": last_complete,
                    "stopped_in": PHASES[PHASES.index(last_complete) + 1] if last_complete != PHASES[-1] else "finished"})
reached = pd.DataFrame(reached)
say("## 2. Where students stop\n")
say(reached.sort_values("participant").to_markdown(index=False))
stops = reached[reached["stopped_in"] != "finished"]["stopped_in"].value_counts()
say(f"\nMost frequent stopping phase: **{stops.idxmax() if len(stops) else 'none'}** ({stops.to_dict()}); "
    f"finished: {(reached['stopped_in'] == 'finished').sum()} of {n}.\n")

# ---------------------------------------------------------------- 3. time on module
# Active time = sum of gaps between consecutive completions, gaps over 4 h ignored (new session)
t = comp.sort_values(["participant", "time"]).copy()
t["gap_min"] = t.groupby("participant")["time"].diff().fillna(0) / 60
t.loc[t["gap_min"] > 240, "gap_min"] = 0
per = t.groupby(["participant", "group"])["gap_min"].sum().reset_index(name="minutes")
per = per.merge(reached[["participant", "stopped_in"]], on="participant")
fin = per[per["stopped_in"] == "finished"]
say("## 3. Time on the module\n")
say(per.assign(hours=(per["minutes"] / 60).round(2)).drop(columns="minutes").to_markdown(index=False))
for grp, plan in [("MOOC", "2-3 h"), ("Blended", "~12-13 h incl. class time")]:
    f = fin[fin["group"] == grp]["minutes"]
    if len(f):
        say(f"\n{grp} (finished only, n={len(f)}): mean **{f.mean() / 60:.1f} h** (min {f.min() / 60:.1f}, max {f.max() / 60:.1f}) - planned {plan}.")
h5ptime = h5p.drop_duplicates(["participant", "activity"]).groupby("activity")["attempt_seconds"].mean().div(60).round(1).sort_values(ascending=False)
say("\nAverage minutes per H5P activity (from the H5P reports):\n")
say(h5ptime.to_frame("minutes").to_markdown())

# ---------------------------------------------------------------- 4. outcomes
say("\n## 4. Assessment and micro-credential\n")
q = grades[grades["item"].str.startswith("Final test")]
say(f"Final test: mean {pd.to_numeric(q['grade'], errors='coerce').mean():.1f} / 10, pass (>=7): "
    f"{(pd.to_numeric(q['grade'], errors='coerce') >= 7).sum()} of {q['grade'].notna().sum()} attempts with a grade.")
b = grades[grades["item"].str.contains("Comparison Brief")]
say(f"Practical task (rubric, %): mean {pd.to_numeric(b['grade'], errors='coerce').mean():.1f}.")
say(f"Badges issued: {len(badges)} ({badges['participant'].tolist()}).\n")

report = "\n".join(lines)
print(report)
if out:
    open(out, "w", encoding="utf-8").write(report)
