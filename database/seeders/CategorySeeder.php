<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        
$categories = [

    // 🍽️ ALIMENTOS, BEBIDAS Y VIDA NOCTURNA
    [
        'name' => 'Restaurantes',
        'icon' => 'utensils',
        'status' => 1,
        'description' => 'Negocios que preparan y sirven comidas completas para consumo en el lugar.'
    ],
    [
        'name' => 'Cafeterías',
        'icon' => 'coffee',
        'status' => 1,
        'description' => 'Lugares especializados en café, bebidas calientes y snacks ligeros.'
    ],
    [
        'name' => 'Comida rápida',
        'icon' => 'hotdog',
        'status' => 1,
        'description' => 'Negocios de alimentos preparados y servidos rápidamente.'
    ],
    [
        'name' => 'Postres y repostería',
        'icon' => 'birthday-cake',
        'status' => 1,
        'description' => 'Venta de dulces, tortas, pasteles y productos de repostería.'
    ],
    [
        'name' => 'Bares y vida nocturna',
        'icon' => 'beer-mug',
        'status' => 1,
        'description' => 'Establecimientos de bebidas alcohólicas y entretenimiento nocturno como bares, pubs o lounges.'
    ],
    [
        'name' => 'Food trucks y puestos de comida',
        'icon' => 'truck-fast',
        'status' => 1,
        'description' => 'Negocios móviles o itinerantes que venden comida o bebidas.'
    ],

    // ❤️ SALUD Y BIENESTAR
    [
        'name' => 'Centros médicos',
        'icon' => 'hospital',
        'status' => 1,
        'description' => 'Clínicas y consultorios de atención médica formal.'
    ],
    [
        'name' => 'Bienestar y terapias',
        'icon' => 'spa',
        'status' => 1,
        'description' => 'Servicios de bienestar general, terapias alternativas y cuidado personal.'
    ],
    [
        'name' => 'Nutrición y dietética',
        'icon' => 'apple-alt',
        'status' => 1,
        'description' => 'Asesoría en alimentación saludable y planes nutricionales.'
    ],
    [
        'name' => 'Gimnasios y fitness',
        'icon' => 'dumbbell',
        'status' => 1,
        'description' => 'Centros de entrenamiento físico y acondicionamiento corporal.'
    ],

    // 🎓 EDUCACIÓN Y CAPACITACIÓN
    [
        'name' => 'Educación',
        'icon' => 'graduation-cap',
        'status' => 1,
        'description' => 'Escuelas, colegios y educación formal.'
    ],
    [
        'name' => 'Formación y capacitación',
        'icon' => 'chalkboard-teacher',
        'status' => 1,
        'description' => 'Cursos, talleres y capacitaciones especializadas.'
    ],

    // 💻 TECNOLOGÍA Y SERVICIOS DIGITALES
    [
        'name' => 'Tecnología y software',
        'icon' => 'laptop',
        'status' => 1,
        'description' => 'Empresas de desarrollo tecnológico, software y soluciones digitales.'
    ],
    [
        'name' => 'E-commerce y tiendas online',
        'icon' => 'store',
        'status' => 1,
        'description' => 'Comercios que venden productos o servicios por internet.'
    ],
    [
        'name' => 'Marketing y publicidad',
        'icon' => 'bullhorn',
        'status' => 1,
        'description' => 'Servicios de promoción, publicidad y estrategias de mercado.'
    ],
    [
        'name' => 'Diseño gráfico y multimedia',
        'icon' => 'palette',
        'status' => 1,
        'description' => 'Servicios creativos de diseño visual y contenido multimedia.'
    ],
    [
        'name' => 'Fintech y pagos digitales',
        'icon' => 'credit-card',
        'status' => 1,
        'description' => 'Empresas que ofrecen soluciones financieras digitales y de pago.'
    ],

    // 🏗️ CONSTRUCCIÓN, HOGAR Y SERVICIOS
    [
        'name' => 'Construcción',
        'icon' => 'hammer',
        'status' => 1,
        'description' => 'Proyectos, obras y servicios en edificación y construcción.'
    ],
    [
        'name' => 'Hogar y reparaciones',
        'icon' => 'tools',
        'status' => 1,
        'description' => 'Servicios de mejoras y arreglos del hogar.'
    ],
    [
        'name' => 'Jardinería y exteriores',
        'icon' => 'leaf',
        'status' => 1,
        'description' => 'Servicios de mantenimiento de jardines y áreas verdes.'
    ],
    [
        'name' => 'Limpieza y aseo',
        'icon' => 'broom',
        'status' => 1,
        'description' => 'Servicios profesionales de limpieza.'
    ],
    [
        'name' => 'Mantenimiento técnico',
        'icon' => 'wrench',
        'status' => 1,
        'description' => 'Mantenimiento de equipos e instalaciones.'
    ],
    [
        'name' => 'Seguridad y vigilancia',
        'icon' => 'shield-alt',
        'status' => 1,
        'description' => 'Servicios de protección física o electrónica.'
    ],

    // ✈️ TURISMO, HOSPEDAJE Y TRANSPORTE
    [
        'name' => 'Turismo',
        'icon' => 'plane',
        'status' => 1,
        'description' => 'Servicios orientados a experiencias turísticas y viajes.'
    ],
    [
        'name' => 'Hoteles y hospedajes',
        'icon' => 'bed',
        'status' => 1,
        'description' => 'Alojamiento para viajeros y turistas.'
    ],
    [
        'name' => 'Agencias de viajes',
        'icon' => 'map-marked-alt',
        'status' => 1,
        'description' => 'Empresas que organizan y venden paquetes turísticos.'
    ],
    [
        'name' => 'Transporte y movilidad',
        'icon' => 'bus',
        'status' => 1,
        'description' => 'Servicios de traslado de personas o mercancías.'
    ],
    [
        'name' => 'Mensajería y domicilios',
        'icon' => 'envelope',
        'status' => 1,
        'description' => 'Empresas que entregan paquetes, envíos o mercancías.'
    ],

    // ⚽ DEPORTES, ENTRETENIMIENTO Y EVENTOS
    [
        'name' => 'Deportes y actividades recreativas',
        'icon' => 'football',
        'status' => 1,
        'description' => 'Negocios relacionados con actividades deportivas y recreación.'
    ],
    [
        'name' => 'Centros deportivos',
        'icon' => 'running',
        'status' => 1,
        'description' => 'Instalaciones para práctica de deportes y entrenamientos.'
    ],
    [
        'name' => 'Entretenimiento',
        'icon' => 'film',
        'status' => 1,
        'description' => 'Lugares de ocio, espectáculos y diversión.'
    ],
    [
        'name' => 'Salones de eventos',
        'icon' => 'glass-cheers',
        'status' => 1,
        'description' => 'Espacios para celebraciones o reuniones sociales.'
    ],
    [
        'name' => 'Eventos y bodas',
        'icon' => 'ring',
        'status' => 1,
        'description' => 'Organización profesional de eventos, bodas o celebraciones.'
    ],
    [
        'name' => 'Fotografía y video',
        'icon' => 'camera',
        'status' => 1,
        'description' => 'Servicios de fotografía y producción audiovisual.'
    ],

    // 👗 COMERCIO Y TIENDAS
    [
        'name' => 'Supermercados y abarrotes',
        'icon' => 'shopping-cart',
        'status' => 1,
        'description' => 'Tiendas con productos de consumo diario.'
    ],
    [
        'name' => 'Tiendas de moda y accesorios',
        'icon' => 'tshirt',
        'status' => 1,
        'description' => 'Comercios de prendas de vestir y complementos.'
    ],
    [
        'name' => 'Tiendas especializadas',
        'icon' => 'gift',
        'status' => 1,
        'description' => 'Comercios con productos específicos o únicos.'
    ],
    [
        'name' => 'Mascotas y servicios pet',
        'icon' => 'paw',
        'status' => 1,
        'description' => 'Productos y servicios para animales de compañía.'
    ],
    [
        'name' => 'Librerías y publicaciones',
        'icon' => 'book',
        'status' => 1,
        'description' => 'Venta de libros, revistas y publicaciones.'
    ],

    // 💼 NEGOCIOS, CONSULTORÍA Y PROFESIONALES
    [
        'name' => 'Consultoría empresarial',
        'icon' => 'briefcase',
        'status' => 1,
        'description' => 'Asesoría profesional para empresas y negocios.'
    ],
    [
        'name' => 'Recursos humanos y reclutamiento',
        'icon' => 'users',
        'status' => 1,
        'description' => 'Servicios de selección y gestión de talento humano.'
    ],
    [
        'name' => 'Contabilidad y servicios fiscales',
        'icon' => 'calculator',
        'status' => 1,
        'description' => 'Servicios contables, impuestos y asesoría financiera.'
    ],
    [
        'name' => 'Legal y jurídico',
        'icon' => 'scale',
        'status' => 1,
        'description' => 'Asesoría y representación legal profesional.'
    ],

    // 🏭 INDUSTRIA Y LOGÍSTICA
    [
        'name' => 'Fabricación y manufactura',
        'icon' => 'industry',
        'status' => 1,
        'description' => 'Empresas de producción industrial o manufacturera.'
    ],
    [
        'name' => 'Logística y cadena de suministro',
        'icon' => 'truck',
        'status' => 1,
        'description' => 'Servicios de transporte, almacenamiento y distribución.'
    ],
    [
        'name' => 'Agricultura y agroindustria',
        'icon' => 'tractor',
        'status' => 1,
        'description' => 'Negocios del sector agropecuario y procesamiento de productos.'
    ],
    [
        'name' => 'Energía renovable y sostenibilidad',
        'icon' => 'solar-panel',
        'status' => 1,
        'description' => 'Empresas enfocadas en energía limpia y prácticas sostenibles.'
    ],
    [
        'name' => 'I+D y laboratorios',
        'icon' => 'flask',
        'status' => 1,
        'description' => 'Investigación, desarrollo tecnológico y análisis de laboratorio.'
    ],

];


        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}
