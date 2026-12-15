# Moodle courses with LLMs

Two projects in one repository:

- **gdtd501-moodle/** - Moodle 5.3 in Docker and Module 3 'Digital Transformation and Global Governance' of the GDTD-501 course (H5P, quizzes, rubric assignment, badge, simulated pilot). See its README.
- **green-digital-chemistry/** - the 'Green and Digital Chemistry' course added to the same Moodle site: interactive intro video, Module 1 in full (12 H5P, 9 tasks, knowledge check, badge), Modules 2-6 outlines. Build: copy gdc/ into the php container at /opt/gdc and run php /opt/gdc/build-gdc.php.

Secrets (.env, passwords) are not in the repository; copy gdtd501-moodle/.env.example to .env.

