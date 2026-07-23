<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // ---------- Configuración del negocio ----------
        Schema::create('ajustes', function (Blueprint $t) {
            $t->id();
            $t->string('clave')->unique();   // 'nombre', 'whatsapp', 'color_acento'…
            $t->text('valor')->nullable();
            $t->timestamps();
        });

        // ---------- Grupos (los 7 filtros del menú) ----------
        Schema::create('grupos', function (Blueprint $t) {
            $t->id();
            $t->string('nombre');            // Café, Fríos, Salados…
            $t->string('slug')->unique();
            $t->string('subtitulo')->nullable();
            $t->unsignedSmallInteger('orden')->default(0);
            $t->boolean('visible')->default(true);
            $t->timestamps();
        });

        // ---------- Categorías (las 27 secciones del menú impreso) ----------
        Schema::create('categorias', function (Blueprint $t) {
            $t->id();
            $t->foreignId('grupo_id')->constrained('grupos')->cascadeOnDelete();
            $t->string('nombre');            // "Expressos 4 oz", "Paninis"…
            $t->unsignedSmallInteger('orden')->default(0);
            $t->boolean('visible')->default(true);
            $t->timestamps();
        });

        // ---------- Productos ----------
        Schema::create('productos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('categoria_id')->constrained('categorias')->cascadeOnDelete();
            $t->string('nombre');
            $t->text('ingredientes')->nullable();   // el texto rojo del menú
            $t->string('foto')->nullable();
            $t->string('foto_thumb')->nullable();
            $t->boolean('contiene_cafe')->default(false);
            $t->boolean('disponible')->default(true);
            $t->boolean('destacado')->default(false);
            $t->unsignedSmallInteger('orden')->default(0);
            $t->timestamps();
        });

        // ---------- Variantes (Caliente/Frío, Crepa/Waffle) ----------
        Schema::create('variantes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $t->string('etiqueta');                  // "Caliente", "Frío", "Waffle"
            $t->decimal('precio', 8, 2);
            $t->boolean('disponible')->default(true);
            $t->unsignedSmallInteger('orden')->default(0);
        });

        // ---------- Grupos de opciones (esencias, proteínas…) ----------
        Schema::create('grupos_opcion', function (Blueprint $t) {
            $t->id();
            $t->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $t->string('titulo');                    // "Elige 1 proteína"
            $t->unsignedTinyInteger('min')->default(1);
            $t->unsignedTinyInteger('max')->default(1);
        });

        Schema::create('opciones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('grupo_opcion_id')->constrained('grupos_opcion')->cascadeOnDelete();
            $t->string('nombre');                    // "Amaretto", "Pollo"
            $t->decimal('precio_extra', 8, 2)->default(0);
            $t->boolean('disponible')->default(true);
        });

        // ---------- Promociones ----------
        Schema::create('promociones', function (Blueprint $t) {
            $t->id();
            $t->string('titulo');
            $t->text('descripcion')->nullable();
            $t->string('imagen')->nullable();
            $t->boolean('fija')->default(false);     // true = no vence
            $t->date('inicia')->nullable();
            $t->date('termina')->nullable();
            $t->boolean('activa')->default(true);
            $t->unsignedSmallInteger('orden')->default(0);
            $t->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * Se eliminan en orden inverso a la creación para no violar
     * las llaves foráneas.
     */
    public function down(): void
    {
        Schema::dropIfExists('promociones');
        Schema::dropIfExists('opciones');
        Schema::dropIfExists('grupos_opcion');
        Schema::dropIfExists('variantes');
        Schema::dropIfExists('productos');
        Schema::dropIfExists('categorias');
        Schema::dropIfExists('grupos');
        Schema::dropIfExists('ajustes');
    }
};
