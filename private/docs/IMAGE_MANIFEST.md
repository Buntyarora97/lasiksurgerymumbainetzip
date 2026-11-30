# Image manifest

All runtime images are local under `public/assets/images/`; no image CDN or remote runtime dependency is used.

## Official Sentra source assets

| Local file | Official source | Use |
|---|---|---|
| `sentra-logo.png`, `favicon.png` | https://sentraclinic.com/wp-content/uploads/2025/03/Sentra-logo-e1743183630300.png | Brand header/footer/favicon |
| `dr-shraddha-sureka.webp` | https://sentraclinic.com/wp-content/uploads/2025/04/Dr.-Shraddha-Surekha-min-1.png | Named official doctor profile |
| `dr-rohit-modi.webp` | https://sentraclinic.com/wp-content/uploads/2025/04/Dr.-Rohit-Modi-min.png | Named official doctor profile |
| `sentra-clinic-official.webp` | https://sentraclinic.com/wp-content/uploads/2025/06/1000688388-min-scaled.jpg | Identified official facility/consultation imagery |

Official source images are not generated patient results. Hospital approval for reuse is a launch checklist item.

## Generated illustrative assets

`corneal-mapping-device.webp`, `cost-discussion-indian-patient.webp`, `family-discussing-eye-care.webp`, `hero-indian-lasik-patient.webp`, `indian-female-runner.webp`, `indian-man-clear-outdoors.webp`, `indian-patient-eye-consultation.webp`, `indian-professional-with-glasses.webp`, `indian-woman-city-commute.webp`, `indian-young-adult-reading.webp`, `lasik-consultation-papers.webp`, `mobile-lasik-consultation-banner.webp`, `ophthalmic-diagnostic-test.webp`, `patient-speaking-with-ophthalmologist.webp`, `premium-eye-clinic-reception-illustrative.webp`, `recovery-at-home-indian-patient.webp`.

These are original AI-generated representative illustrations created for this project. They do not depict identified Sentra doctors, real patients, actual procedures, outcomes or the actual clinic. Templates and gallery captions identify them as illustrative. No named doctor portrait was AI-generated.

## Optimisation and uploads

Generated PNG masters were resized where appropriate and converted to WebP (quality 84–88). The hero is 1536×1024; most editorial illustrations are 1024×768. Uploads through Admin accept only actual JPG/PNG/WebP content, maximum 5 MB, randomise filenames and retain alt/source/approval metadata. SVG, HTML and executable upload types are blocked by validation and `public/uploads/.htaccess`.
