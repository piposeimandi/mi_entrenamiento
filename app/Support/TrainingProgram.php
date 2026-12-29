<?php

namespace App\Support;

class TrainingProgram
{
    public static function dayLabels(): array
    {
        return [
            'Lunes' => 'Piernas',
            'Miércoles' => 'Espalda',
            'Viernes' => 'Hombros y abdomen',
        ];
    }

    public static function routineDays(): array
    {
        return array_keys(self::dayLabels());
    }

    public static function exercises(): array
    {
        return [
            'squat' => ['name' => 'Sentadilla con mancuerna', 'muscles' => 'Cuádriceps y glúteos', 'sets' => 3, 'reps' => '10–12', 'rest' => 90, 'weight' => 'Empezá sin peso o con una carga liviana.', 'how' => ['Sostené una mancuerna cerca del pecho, o practicá primero sin peso.', 'Separá los pies aproximadamente al ancho de hombros; puntas levemente hacia afuera.', 'Llevá la cadera hacia abajo y atrás, flexionando las rodillas.', 'Bajá solo hasta donde mantengas equilibrio y una postura cómoda.', 'Empujá el piso con todo el pie para volver a pararte.'], 'care' => ['No dejes que las rodillas se metan hacia adentro.', 'No levantes los talones ni fuerces profundidad.', 'Mantené el tronco firme; no redondees la espalda.']],
            'floor' => ['name' => 'Press de pecho en el suelo', 'muscles' => 'Pectorales y tríceps', 'sets' => 3, 'reps' => '8–12', 'rest' => 90, 'weight' => 'Carga liviana que controles sin arquear la espalda.', 'how' => ['Acostate boca arriba con rodillas flexionadas y pies apoyados.', 'Sostené una mancuerna en cada mano, codos apoyados cerca del suelo y algo separados del torso.', 'Empujá las mancuernas hacia arriba sin chocarlas.', 'Bajá despacio hasta que los brazos superiores contacten suavemente el piso.'], 'care' => ['No rebotes los codos contra el suelo.', 'No arquees exageradamente la zona lumbar.', 'Si molesta el hombro, detené el movimiento.']],
            'bridge' => ['name' => 'Puente de glúteos', 'muscles' => 'Glúteos y parte posterior de las piernas', 'sets' => 2, 'reps' => '12–15', 'rest' => 60, 'weight' => 'Primero sin peso.', 'how' => ['Acostate boca arriba con rodillas flexionadas y pies apoyados al ancho de caderas.', 'Apoyá los brazos a los costados y activá suavemente el abdomen.', 'Empujá con los pies y elevá la pelvis hasta formar una línea cómoda entre hombros, cadera y rodillas.', 'Bajá despacio sin dejarte caer.'], 'care' => ['No arquees la zona lumbar al subir.', 'No empujes con el cuello.', 'Si provoca dolor de espalda, detenete.']],
            'row' => ['name' => 'Remo con mancuerna', 'muscles' => 'Espalda y bíceps', 'sets' => 3, 'reps' => '10–12 por lado', 'rest' => 90, 'weight' => 'Empezá liviano y sin balancear el tronco.', 'how' => ['Apoyá una mano en una silla firme y estable; retrasá un poco los pies.', 'Inclinate desde la cadera manteniendo la espalda cómoda y larga.', 'Con la otra mano, llevá la mancuerna hacia la cadera.', 'Bajá lento y repetí. Hacé ambos lados.'], 'care' => ['No gires el tronco para levantar más peso.', 'No tires del hombro hacia la oreja.', 'Si la posición inclinada molesta la espalda, suspendé y consultá una variante.']],
            'lateral' => ['name' => 'Elevación lateral', 'muscles' => 'Hombros (deltoides)', 'sets' => 2, 'reps' => '10–12', 'rest' => 60, 'weight' => 'Muy liviano: suele requerir menos peso que otros ejercicios.', 'how' => ['Parate con una mancuerna liviana en cada mano, brazos a los costados.', 'Flexioná apenas los codos.', 'Elevá los brazos hacia los lados hasta una altura cómoda, como máximo cerca de los hombros.', 'Bajá lentamente sin dejar caer las mancuernas.'], 'care' => ['No te impulses ni balancees el cuerpo.', 'No subas los hombros hacia las orejas.', 'No hace falta subir más alto que los hombros.']],
            'deadbug' => ['name' => 'Dead bug (bicho muerto)', 'muscles' => 'Abdominales y estabilidad del tronco', 'sets' => 2, 'reps' => '6–10 por lado', 'rest' => 45, 'weight' => 'Sin peso.', 'how' => ['Acostate boca arriba; levantá brazos hacia el techo y piernas con rodillas flexionadas.', 'Activá suavemente el abdomen, sin contener la respiración.', 'Estirá despacio una pierna y el brazo contrario, solo hasta donde controles la espalda.', 'Volvé al centro y alterná los lados.'], 'care' => ['No fuerces la zona lumbar contra el piso.', 'Acortá el recorrido si la espalda se arquea o molesta.', 'Respirá durante todo el ejercicio.']],
            'hinge' => ['name' => 'Peso muerto rumano con mancuernas', 'muscles' => 'Glúteos e isquiotibiales', 'sets' => 3, 'reps' => '8–12', 'rest' => 90, 'weight' => 'Primero practicá el gesto sin peso; progresá con mucha cautela.', 'how' => ['Parate con pies al ancho de caderas y mancuernas delante de los muslos.', 'Flexioná apenas las rodillas y llevá la cadera hacia atrás.', 'Dejá que las mancuernas bajen cerca de las piernas, manteniendo la espalda en posición cómoda.', 'Frená cuando sientas tensión detrás de los muslos, sin buscar tocar el piso.', 'Empujá la cadera hacia adelante para volver a pararte.'], 'care' => ['No redondees la espalda ni bajes más de lo que controlás.', 'El movimiento nace en la cadera, no en las rodillas.', 'Por tus antecedentes de molestia lumbar, dejalo pendiente hasta comprobar tolerancia con una versión sin carga; si provoca dolor, no lo hagas.']],
            'press' => ['name' => 'Press de hombros', 'muscles' => 'Hombros y tríceps', 'sets' => 2, 'reps' => '8–10', 'rest' => 90, 'weight' => 'Muy liviano al principio.', 'how' => ['Parate firme, con abdomen suavemente activo.', 'Sostené las mancuernas a la altura de los hombros.', 'Empujá hacia arriba sin arquear la espalda.', 'Bajá controladamente hasta la posición inicial.'], 'care' => ['No arquees la zona lumbar para completar la repetición.', 'No bloquees bruscamente los codos.', 'Si genera tensión en cuello u hombros, suspendé.']],
            'lunge' => ['name' => 'Zancada hacia atrás', 'muscles' => 'Piernas y glúteos', 'sets' => 2, 'reps' => '8 por pierna', 'rest' => 90, 'weight' => 'Empezá sin peso y con apoyo cercano para equilibrio.', 'how' => ['Parate con pies separados al ancho de caderas, cerca de una pared o silla estable.', 'Llevá un pie hacia atrás y bajá solo un poco, manteniendo el equilibrio.', 'Empujá con el pie delantero para volver.', 'Alterná las piernas.'], 'care' => ['Usá un recorrido corto al principio.', 'Mantené la rodilla delantera alineada con el pie.', 'No agregues mancuernas hasta dominar el equilibrio.']],
            'curl' => ['name' => 'Curl de bíceps', 'muscles' => 'Bíceps', 'sets' => 2, 'reps' => '10–12', 'rest' => 60, 'weight' => 'Liviano y sin dolor en el antebrazo.', 'how' => ['Parate con los brazos a los costados y palmas hacia adelante.', 'Flexioná los codos para acercar las mancuernas a los hombros.', 'Bajá despacio hasta casi estirar los brazos.', 'Mantené los codos cerca del cuerpo.'], 'care' => ['No balancees el tronco.', 'No dobles las muñecas.', 'Por tu antecedente de debilidad en el antebrazo izquierdo, usá poca carga y frená si aparece dolor, hormigueo o pérdida de fuerza.']],
            'bird' => ['name' => 'Bird dog (brazo y pierna contrarios)', 'muscles' => 'Estabilidad del tronco y glúteos', 'sets' => 2, 'reps' => '6–10 por lado', 'rest' => 45, 'weight' => 'Sin peso.', 'how' => ['Ponete en cuatro apoyos, manos debajo de hombros y rodillas debajo de caderas.', 'Activá suavemente el abdomen y mantené la espalda cómoda.', 'Estirá un brazo y la pierna contraria sin girar la pelvis.', 'Volvé despacio y cambiá de lado.'], 'care' => ['No eleves la pierna más allá de la línea del cuerpo.', 'Evitá hundir o redondear la espalda.', 'Hacé el movimiento corto si perdés estabilidad.']],
        ];
    }

    public static function routines(): array
    {
        return [
            'Lunes' => ['squat', 'bridge'],
            'Miércoles' => ['row', 'bird'],
            'Viernes' => ['lateral', 'deadbug'],
        ];
    }

    public static function pushupPlan(): array
    {
        return [
            'Lunes' => ['label' => 'Día 1', 'reps' => [9, 8, 7, 6, 5], 'rest' => '1:00', 'rest_seconds' => 60],
            'Miércoles' => ['label' => 'Día 2', 'reps' => [10, 8, 8, 7, 6], 'rest' => '1:30', 'rest_seconds' => 90],
            'Viernes' => ['label' => 'Día 3', 'reps' => [9, 9, 8, 8, 8], 'rest' => '2:00', 'rest_seconds' => 120],
        ];
    }

    public static function libraryKeys(): array
    {
        return ['squat', 'bridge', 'row', 'lateral', 'deadbug', 'bird', 'floor', 'hinge', 'press', 'lunge', 'curl'];
    }
}
