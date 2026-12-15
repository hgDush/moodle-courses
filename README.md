# Moodle courses built with LLMs

**Team**

1. Dushmitha Chamod
2. Shavinda Perera

This repository holds two projects on one self-hosted Moodle site.

| Folder | What it is |
|---|---|
| [`gdtd501-moodle/`](gdtd501-moodle/) | Moodle 5.3 LTS in Docker, plus Module 3 "Digital Transformation and Global Governance" of the course *Gender and Digital Transformation in Diplomacy* (GDTD-501) |
| [`green-digital-chemistry/`](green-digital-chemistry/) | The course *Green and Digital Chemistry*, added to the same Moodle site |

## 1. GDTD-501, Module 3

- **Platform:** Docker Compose with 7 services: PHP 8.3-FPM, nginx, PostgreSQL 17, Caddy (HTTPS), Mailpit, cron and backup.
- **Content:** 12 H5P elements, a question bank, a quiz with randomised questions, a rubric-graded practical task and a micro-credential badge.
- **Pilot:** a pilot with **simulated** learners (script-generated data, clearly labelled). The analysis and report are in `course/pilot/`.
- **Details:** setup and run instructions are in [`gdtd501-moodle/README.md`](gdtd501-moodle/README.md).

## 2. Green and Digital Chemistry

- **Welcome:** an interactive introduction video (2.5 min, English subtitles, in-video questions).
- **Module 1, in full:** Learn → Explore → Apply → Check → Reflect.
  - 12 H5P activities: interactive book, timeline, drag and drop, hotspots, branching scenario and others.
  - 9 practical tasks.
  - A 22-question knowledge check with randomised calculations.
  - A forum, a reflection journal and the badge *Green Chemistry Foundations*.
- **Modules 2–6:** outcomes, flashcards and a short quiz each.
- **Resources:** a glossary, a formula sheet (MathJax) and references.
- **Source material:** Egerton University e-textbooks, Modules 1–6.

**Build:** with the Moodle stack running, copy `green-digital-chemistry/gdc/` into the `php` container at `/opt/gdc`, then run:

```
docker compose exec -u www-data php php /opt/gdc/build-gdc.php
```

**Still to add:** the full Module 1 task instructions and rubrics, which come from the lab manual (not yet received).

## Quick start

```bash
cd gdtd501-moodle
cp .env.example .env        # then set your own passwords in .env
docker compose up -d --build
./scripts/install.sh && ./scripts/configure.sh && ./scripts/create-users.sh
```

Then open https://localhost.

## Notes

- **Secrets:** no secrets are stored here. `.env`, passwords and backups are excluded by `.gitignore`.
- **AI use:** large language models (Claude) helped generate the configuration, scripts and course content. Every result was checked on the running site.
- **Images:** all images and the video were drawn with code. None are AI-generated photos.
- **Pilot data:** the pilot data are simulated, not real learners.
