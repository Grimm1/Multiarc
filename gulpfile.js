const gulp = require('gulp');
const cleanCSS = require('gulp-clean-css');
const concat = require('gulp-concat');
const rename = require('gulp-rename');

// Admin CSS: combine admin + rcon console
gulp.task('css-admin', () => {
    return gulp.src([
        'assets/css/admin.css',
        'assets/css/rcon-console.css'
    ])
    .pipe(concat('multiarc-admin.css'))
    .pipe(gulp.dest('assets/css/'))           // Regular version
    .pipe(cleanCSS({ compatibility: 'ie11' })) // Minify
    .pipe(rename({ suffix: '.min' }))
    .pipe(gulp.dest('assets/css/'));          // multiarc-admin.min.css
});

// Frontend Monitor + RCON
gulp.task('css-frontend', () => {
    return gulp.src([
        'assets/css/monitor-base.css',
        'assets/css/rcon-frontend.css'
    ])
    .pipe(concat('multiarc-frontend.css'))
    .pipe(gulp.dest('assets/css/'))
    .pipe(cleanCSS({ compatibility: 'ie11' }))
    .pipe(rename({ suffix: '.min' }))
    .pipe(gulp.dest('assets/css/'));
});

// Optional: Combine all into one if you prefer maximum reduction (not recommended for admin/frontend separation)
gulp.task('css-all', () => {
    return gulp.src([
        'assets/css/admin.css',
        'assets/css/rcon-console.css',
        'assets/css/monitor-base.css',
        'assets/css/rcon-frontend.css'
    ])
    .pipe(concat('multiarc-all.css'))
    .pipe(gulp.dest('assets/css/'))
    .pipe(cleanCSS())
    .pipe(rename({ suffix: '.min' }))
    .pipe(gulp.dest('assets/css/'));
});

// Default task: run both main ones
gulp.task('default', gulp.parallel('css-admin', 'css-frontend'));