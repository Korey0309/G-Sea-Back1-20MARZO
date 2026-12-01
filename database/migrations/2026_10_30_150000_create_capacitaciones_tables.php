<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Cursos de capacitación por promotoría (workspace)
        Schema::create('capacitacion_cursos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('titulo', 190);
            $table->string('slug', 220)->nullable();
            $table->string('subtitulo', 255)->nullable();
            $table->text('descripcion')->nullable();
            $table->json('objetivos_json')->nullable();
            $table->string('categoria', 120)->default('General');
            $table->string('nivel', 40)->default('basico'); // basico | intermedio | avanzado
            $table->unsignedInteger('duracion_minutos')->default(0);
            $table->string('portada_disk', 40)->default('local');
            $table->string('portada_path', 1024)->nullable();
            $table->string('logo_constancia_path', 1024)->nullable();
            $table->string('responsable_nombre', 150)->nullable();
            $table->string('responsable_cargo', 150)->nullable();
            $table->string('estado', 30)->default('borrador'); // borrador | publicado | archivado
            $table->boolean('requiere_examen_aprobado')->default(false);
            $table->unsignedTinyInteger('porcentaje_minimo_video')->default(85);
            $table->timestamp('publicado_at')->nullable();
            $table->timestamp('archivado_at')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'estado'], 'cap_cursos_ws_estado_idx');
            $table->index(['workspace_id', 'categoria'], 'cap_cursos_ws_categoria_idx');
        });

        // 2. Módulos o unidades del curso
        Schema::create('capacitacion_modulos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->foreignId('curso_id')->constrained('capacitacion_cursos')->cascadeOnDelete();
            $table->string('titulo', 190);
            $table->text('descripcion')->nullable();
            $table->unsignedInteger('orden')->default(1);
            $table->unsignedInteger('duracion_minutos')->default(0);
            $table->boolean('es_obligatorio')->default(true);
            $table->timestamps();

            $table->index(['curso_id', 'orden'], 'cap_modulos_curso_orden_idx');
            $table->index(['workspace_id', 'curso_id'], 'cap_modulos_ws_curso_idx');
        });

        // 3. Lecciones dentro de cada módulo
        Schema::create('capacitacion_lecciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->foreignId('curso_id')->constrained('capacitacion_cursos')->cascadeOnDelete();
            $table->foreignId('modulo_id')->constrained('capacitacion_modulos')->cascadeOnDelete();
            $table->string('titulo', 190);
            $table->string('resumen', 500)->nullable();
            $table->string('tipo', 40)->default('video'); // video | pdf | documento | texto | enlace | evaluacion
            $table->longText('contenido_html')->nullable();
            $table->string('video_proveedor', 40)->nullable(); // local | youtube | vimeo | externo
            $table->string('video_url', 2048)->nullable();
            $table->unsignedInteger('duracion_minutos')->default(0);
            $table->unsignedInteger('duracion_segundos')->default(0);
            $table->unsignedInteger('orden')->default(1);
            $table->boolean('es_obligatoria')->default(true);
            $table->timestamps();

            $table->index(['modulo_id', 'orden'], 'cap_lecciones_modulo_orden_idx');
            $table->index(['curso_id', 'es_obligatoria'], 'cap_lecciones_curso_oblig_idx');
            $table->index(['workspace_id', 'curso_id'], 'cap_lecciones_ws_curso_idx');
        });

        // 4. Recursos educativos asociados a una lección (videos, PDFs, imágenes, descargables)
        Schema::create('capacitacion_recursos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->foreignId('curso_id')->constrained('capacitacion_cursos')->cascadeOnDelete();
            $table->foreignId('leccion_id')->constrained('capacitacion_lecciones')->cascadeOnDelete();
            $table->string('tipo', 40)->default('documento'); // video | pdf | documento | imagen | enlace
            $table->string('titulo', 255);
            $table->string('nombre_original', 255)->nullable();
            $table->string('mime_type', 150)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->unsignedInteger('duracion_segundos')->nullable();
            $table->string('disk', 40)->default('local');
            $table->string('path', 1024)->nullable();
            $table->string('url_externa', 2048)->nullable();
            $table->boolean('es_principal')->default(true);
            $table->boolean('es_descargable')->default(true);
            $table->unsignedInteger('orden')->default(1);
            $table->timestamps();

            $table->index(['leccion_id', 'es_principal', 'orden'], 'cap_recursos_leccion_princ_orden_idx');
            $table->index(['workspace_id', 'curso_id'], 'cap_recursos_ws_curso_idx');
        });

        // 5. Exámenes y evaluaciones del curso o módulo
        Schema::create('capacitacion_examenes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->foreignId('curso_id')->constrained('capacitacion_cursos')->cascadeOnDelete();
            $table->foreignId('modulo_id')->nullable()->constrained('capacitacion_modulos')->nullOnDelete();
            $table->foreignId('leccion_id')->nullable()->constrained('capacitacion_lecciones')->nullOnDelete();
            $table->string('titulo', 190);
            $table->text('descripcion')->nullable();
            $table->text('instrucciones')->nullable();
            $table->decimal('calificacion_minima', 5, 2)->default(80.00);
            $table->unsignedTinyInteger('max_intentos')->default(3); // 0 = ilimitados
            $table->unsignedSmallInteger('tiempo_limite_minutos')->nullable();
            $table->boolean('es_obligatorio')->default(true);
            $table->unsignedInteger('orden')->default(1);
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index(['curso_id', 'activo', 'es_obligatorio'], 'cap_examenes_curso_act_oblig_idx');
            $table->index(['workspace_id', 'curso_id'], 'cap_examenes_ws_curso_idx');
        });

        // 6. Preguntas del examen
        Schema::create('capacitacion_preguntas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->foreignId('examen_id')->constrained('capacitacion_examenes')->cascadeOnDelete();
            $table->string('tipo', 40)->default('opcion_multiple'); // opcion_multiple | verdadero_falso
            $table->text('enunciado');
            $table->text('explicacion')->nullable();
            $table->decimal('puntaje', 6, 2)->default(1.00);
            $table->unsignedInteger('orden')->default(1);
            $table->timestamps();

            $table->index(['examen_id', 'orden'], 'cap_preguntas_examen_orden_idx');
        });

        // 7. Opciones de respuesta de cada pregunta
        Schema::create('capacitacion_opciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->foreignId('pregunta_id')->constrained('capacitacion_preguntas')->cascadeOnDelete();
            $table->string('inciso', 10)->default('A');
            $table->text('texto');
            $table->boolean('es_correcta')->default(false);
            $table->unsignedInteger('orden')->default(1);
            $table->timestamps();

            $table->index(['pregunta_id', 'orden'], 'cap_opciones_pregunta_orden_idx');
        });

        // 8. Asignaciones de cursos a usuarios/agentes verificados del workspace
        // Protegido con restrictOnDelete sobre curso_id y user_id para impedir pérdida accidental de historial.
        Schema::create('capacitacion_asignaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->foreignId('curso_id')->constrained('capacitacion_cursos')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('agente_workspace_id')->nullable()->constrained('agente_workspaces')->nullOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('destinatario_nombre', 255);
            $table->string('destinatario_email', 255);
            $table->string('estado', 30)->default('pendiente'); // pendiente | en_progreso | completado | vencido
            $table->decimal('porcentaje_avance', 5, 2)->default(0.00);
            $table->decimal('calificacion_final', 5, 2)->nullable();
            $table->boolean('aprobado')->default(false);
            $table->foreignId('ultima_leccion_id')->nullable()->constrained('capacitacion_lecciones')->nullOnDelete();
            $table->timestamp('fecha_asignacion')->useCurrent();
            $table->date('fecha_limite')->nullable();
            $table->timestamp('fecha_inicio')->nullable();
            $table->timestamp('fecha_completado')->nullable();
            $table->timestamps();

            $table->unique(['workspace_id', 'curso_id', 'user_id'], 'cap_asig_ws_curso_user_unique');
            $table->index(['workspace_id', 'user_id', 'estado'], 'cap_asig_ws_user_estado_idx');
            $table->index(['workspace_id', 'agente_workspace_id'], 'cap_asig_ws_agente_ws_idx');
            $table->index(['workspace_id', 'curso_id', 'estado'], 'cap_asig_ws_curso_estado_idx');
        });

        // 9. Progreso de lecciones por asignación
        // Usa nullOnDelete en leccion_id y guarda leccion_titulo_snapshot para conservar historial académico.
        Schema::create('capacitacion_progreso_lecciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->foreignId('asignacion_id')->constrained('capacitacion_asignaciones')->restrictOnDelete();
            $table->foreignId('curso_id')->constrained('capacitacion_cursos')->restrictOnDelete();
            $table->foreignId('leccion_id')->nullable()->constrained('capacitacion_lecciones')->nullOnDelete();
            $table->string('leccion_titulo_snapshot', 255)->nullable();
            $table->string('estado', 30)->default('en_progreso'); // en_progreso | completada
            $table->unsignedInteger('segundos_vistos')->default(0);
            $table->unsignedInteger('duracion_total_segundos')->default(0);
            $table->decimal('porcentaje_visto', 5, 2)->default(0.00);
            $table->timestamp('completada_at')->nullable();
            $table->timestamp('ultimo_acceso_at')->nullable();
            $table->timestamps();

            $table->unique(['asignacion_id', 'leccion_id'], 'cap_prog_asig_leccion_unique');
            $table->index(['workspace_id', 'asignacion_id', 'estado'], 'cap_prog_ws_asig_estado_idx');
        });

        // 10. Intentos de examen presentados por el agente
        // Protegido con restrictOnDelete sobre asignacion_id, curso_id, examen_id y user_id para preservar auditoría.
        Schema::create('capacitacion_intentos_examen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->foreignId('asignacion_id')->constrained('capacitacion_asignaciones')->restrictOnDelete();
            $table->foreignId('curso_id')->constrained('capacitacion_cursos')->restrictOnDelete();
            $table->foreignId('examen_id')->constrained('capacitacion_examenes')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('examen_titulo_snapshot', 255)->nullable();
            $table->unsignedSmallInteger('numero_intento')->default(1);
            $table->string('estado', 30)->default('enviado'); // en_curso | enviado
            $table->decimal('puntaje_obtenido', 6, 2)->default(0.00);
            $table->decimal('puntaje_maximo', 6, 2)->default(0.00);
            $table->decimal('calificacion', 5, 2)->default(0.00);
            $table->decimal('calificacion_minima_snapshot', 5, 2)->default(80.00);
            $table->boolean('aprobado')->default(false);
            $table->timestamp('iniciado_at')->useCurrent();
            $table->timestamp('enviado_at')->nullable();
            $table->timestamps();

            $table->unique(['asignacion_id', 'examen_id', 'numero_intento'], 'cap_intento_asig_exam_num_unique');
            $table->index(['workspace_id', 'asignacion_id', 'examen_id'], 'cap_intento_ws_asig_exam_idx');
            $table->index(['workspace_id', 'user_id', 'aprobado'], 'cap_intento_ws_user_aprob_idx');
        });

        // 11. Respuestas detalladas de cada intento de examen con snapshot histórico
        Schema::create('capacitacion_respuestas_intento', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->foreignId('intento_id')->constrained('capacitacion_intentos_examen')->cascadeOnDelete();
            $table->foreignId('pregunta_id')->nullable()->constrained('capacitacion_preguntas')->nullOnDelete();
            $table->foreignId('opcion_id')->nullable()->constrained('capacitacion_opciones')->nullOnDelete();
            $table->text('enunciado_snapshot')->nullable();
            $table->string('inciso_seleccionado_snapshot', 10)->nullable();
            $table->text('opcion_texto_snapshot')->nullable();
            $table->boolean('es_correcta')->default(false);
            $table->decimal('puntaje_obtenido', 6, 2)->default(0.00);
            $table->timestamps();

            $table->index(['intento_id', 'pregunta_id'], 'cap_resp_intento_pregunta_idx');
        });

        // 12. Constancias emitidas con snapshot histórico inmutable
        Schema::create('capacitacion_constancias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->foreignId('asignacion_id')->constrained('capacitacion_asignaciones')->restrictOnDelete();
            $table->foreignId('curso_id')->constrained('capacitacion_cursos')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('agente_workspace_id')->nullable()->constrained('agente_workspaces')->nullOnDelete();
            $table->string('folio', 64)->unique();
            $table->string('codigo_verificacion', 64)->unique();
            $table->string('nombre_agente', 255);
            $table->string('nombre_curso', 255);
            $table->string('nombre_promotoria', 255);
            $table->string('duracion_texto', 120)->nullable();
            $table->decimal('calificacion_obtenida', 5, 2)->nullable();
            $table->string('responsable_nombre', 150)->nullable();
            $table->string('responsable_cargo', 150)->nullable();
            $table->timestamp('fecha_emision')->useCurrent();
            $table->string('disk', 40)->default('local');
            $table->string('pdf_path', 1024);
            $table->string('sha256_hash', 64)->nullable();
            $table->timestamps();

            $table->unique(['workspace_id', 'asignacion_id'], 'cap_constancia_ws_asig_unique');
            $table->index(['workspace_id', 'user_id'], 'cap_constancia_ws_user_idx');
            $table->index(['workspace_id', 'curso_id'], 'cap_constancia_ws_curso_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('capacitacion_constancias');
        Schema::dropIfExists('capacitacion_respuestas_intento');
        Schema::dropIfExists('capacitacion_intentos_examen');
        Schema::dropIfExists('capacitacion_progreso_lecciones');
        Schema::dropIfExists('capacitacion_asignaciones');
        Schema::dropIfExists('capacitacion_opciones');
        Schema::dropIfExists('capacitacion_preguntas');
        Schema::dropIfExists('capacitacion_examenes');
        Schema::dropIfExists('capacitacion_recursos');
        Schema::dropIfExists('capacitacion_lecciones');
        Schema::dropIfExists('capacitacion_modulos');
        Schema::dropIfExists('capacitacion_cursos');
    }
};
