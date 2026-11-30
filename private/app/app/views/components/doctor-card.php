<article class="doctor-card">
  <a class="doctor-photo" href="<?= url($doctor['slug']) ?>"><img src="<?= !empty($doctor['portrait_approval']) ? '/uploads/' . e($doctor['portrait']) : asset('images/' . ($doctor['portrait'] ?? (($doctor['slug'] ?? 'dr-shraddha-sureka') . '.webp'))) ?>" width="540" height="540" loading="lazy" alt="<?= e($doctor['name']) ?>, official Sentra portrait"></a>
  <div><span class="eyebrow">SENTRA EYE HOSPITAL</span><h3><a href="<?= url($doctor['slug']) ?>"><?= e($doctor['name']) ?></a></h3><p class="doctor-specialty"><?= e($doctor['specialty']) ?></p><p><?= e($doctor['description']) ?></p><a class="text-link" href="<?= url($doctor['slug']) ?>">View doctor profile <span aria-hidden="true">→</span></a></div>
</article>
