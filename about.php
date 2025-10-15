<?php
/**
 * صفحة حول التطبيق لتطبيق صحراوي
 * About page for Sahrawi Transportation App
 * 
 * متطلب PDF رقم 2: صفحة حول - عرض معلومات عن الموقع
 */

$page_title = 'حول التطبيق - صحراوي';
require_once 'includes/header.php';
?>

<div class="container">
    <!-- القسم الرئيسي -->
    <div class="hero-section" style="margin-bottom: 40px;">
        <h1 style="color: var(--text-color); margin-bottom: 20px;">
            <i class="fas fa-info-circle"></i> حول تطبيق صحراوي
        </h1>
        <p style="font-size: 1.2rem; color: var(--text-color); opacity: 0.9;">
            تطبيق النقل الأول في الأردن لحجز المقاعد في السيارات للتنقل بين المحافظات
        </p>
    </div>
    
    <!-- قصة التطبيق -->
    <div class="card" style="margin-bottom: 30px;">
        <h2 style="color: var(--primary-color); margin-bottom: 20px;">
            <i class="fas fa-book-open"></i> قصة صحراوي
        </h2>
        <div style="line-height: 1.8; font-size: 1.1rem;">
            <p style="margin-bottom: 20px;">
                وُلدت فكرة تطبيق صحراوي من الحاجة الملحة لحل مشكلة النقل بين محافظات الأردن. 
                في عالم يتسارع فيه الإيقاع ويزداد الطلب على وسائل النقل المريحة والآمنة، 
                رأينا الحاجة لمنصة تجمع بين الركاب والسائقين بطريقة سهلة وموثوقة.
            </p>
            <p style="margin-bottom: 20px;">
                اسم "صحراوي" مستوحى من الطبيعة الصحراوية الجميلة للأردن، والتي تمثل الأصالة والقوة والتحمل. 
                كما أن الصحراء تربط بين المناطق المختلفة، كذلك يهدف تطبيقنا إلى ربط محافظات الأردن 
                وتسهيل التنقل بينها.
            </p>
            <p>
                نحن نؤمن بأن النقل يجب أن يكون متاحاً للجميع، آمناً، مريحاً، وبأسعار معقولة. 
                لذلك طورنا صحراوي ليكون الحل الأمثل لاحتياجات النقل في الأردن.
            </p>
        </div>
    </div>
    
    <!-- رؤيتنا ورسالتنا -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 30px;">
        <div class="card">
            <h3 style="color: var(--primary-color); margin-bottom: 15px;">
                <i class="fas fa-eye"></i> رؤيتنا
            </h3>
            <p style="line-height: 1.6;">
                أن نكون المنصة الرائدة في مجال النقل المشترك في الأردن والمنطقة، 
                ونساهم في تطوير نظام نقل مستدام وصديق للبيئة يخدم جميع فئات المجتمع.
            </p>
        </div>
        
        <div class="card">
            <h3 style="color: var(--primary-color); margin-bottom: 15px;">
                <i class="fas fa-bullseye"></i> رسالتنا
            </h3>
            <p style="line-height: 1.6;">
                تقديم خدمات نقل آمنة ومريحة وبأسعار معقولة، من خلال ربط الركاب بالسائقين 
                عبر منصة تقنية متطورة تضمن تجربة استخدام سهلة وموثوقة.
            </p>
        </div>
    </div>
    
    <!-- مميزات التطبيق -->
    <div class="card" style="margin-bottom: 30px;">
        <h2 style="color: var(--primary-color); margin-bottom: 20px;">
            <i class="fas fa-star"></i> مميزات تطبيق صحراوي
        </h2>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
            <div style="padding: 20px; background-color: var(--light-sand); border-radius: 8px;">
                <div style="font-size: 2rem; color: var(--primary-color); margin-bottom: 10px;">
                    <i class="fas fa-search"></i>
                </div>
                <h4 style="margin-bottom: 10px;">بحث سهل وسريع</h4>
                <p style="font-size: 0.9rem; line-height: 1.5;">
                    ابحث عن الرحلات المتاحة بسهولة حسب المحافظة والتاريخ والوقت المناسب لك.
                </p>
            </div>
            
            <div style="padding: 20px; background-color: var(--light-sand); border-radius: 8px;">
                <div style="font-size: 2rem; color: var(--primary-color); margin-bottom: 10px;">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h4 style="margin-bottom: 10px;">أمان وموثوقية</h4>
                <p style="font-size: 0.9rem; line-height: 1.5;">
                    جميع السائقين مسجلين ومعتمدين، مع نظام تقييم شامل لضمان أفضل تجربة.
                </p>
            </div>
            
            <div style="padding: 20px; background-color: var(--light-sand); border-radius: 8px;">
                <div style="font-size: 2rem; color: var(--primary-color); margin-bottom: 10px;">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <h4 style="margin-bottom: 10px;">أسعار تنافسية</h4>
                <p style="font-size: 0.9rem; line-height: 1.5;">
                    أسعار عادلة ومناسبة للجميع، مع إمكانية مقارنة الأسعار بين الرحلات المختلفة.
                </p>
            </div>
            
            <div style="padding: 20px; background-color: var(--light-sand); border-radius: 8px;">
                <div style="font-size: 2rem; color: var(--primary-color); margin-bottom: 10px;">
                    <i class="fas fa-clock"></i>
                </div>
                <h4 style="margin-bottom: 10px;">مرونة في المواعيد</h4>
                <p style="font-size: 0.9rem; line-height: 1.5;">
                    رحلات متنوعة في أوقات مختلفة لتناسب جدولك اليومي واحتياجاتك.
                </p>
            </div>
            
            <div style="padding: 20px; background-color: var(--light-sand); border-radius: 8px;">
                <div style="font-size: 2rem; color: var(--primary-color); margin-bottom: 10px;">
                    <i class="fas fa-mobile-alt"></i>
                </div>
                <h4 style="margin-bottom: 10px;">سهولة الاستخدام</h4>
                <p style="font-size: 0.9rem; line-height: 1.5;">
                    واجهة بسيطة وسهلة الاستخدام تمكنك من الحجز في خطوات قليلة.
                </p>
            </div>
            
            <div style="padding: 20px; background-color: var(--light-sand); border-radius: 8px;">
                <div style="font-size: 2rem; color: var(--primary-color); margin-bottom: 10px;">
                    <i class="fas fa-headset"></i>
                </div>
                <h4 style="margin-bottom: 10px;">دعم فني متميز</h4>
                <p style="font-size: 0.9rem; line-height: 1.5;">
                    فريق دعم فني متاح لمساعدتك في أي وقت وحل أي مشكلة قد تواجهها.
                </p>
            </div>
        </div>
    </div>
    
    <!-- كيفية الاستخدام -->
    <div class="card" style="margin-bottom: 30px;">
        <h2 style="color: var(--primary-color); margin-bottom: 20px;">
            <i class="fas fa-question-circle"></i> كيفية استخدام صحراوي
        </h2>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px;">
            <!-- للركاب -->
            <div>
                <h3 style="color: var(--secondary-color); margin-bottom: 15px;">
                    <i class="fas fa-user"></i> للركاب
                </h3>
                <ol style="line-height: 1.8; padding-right: 20px;">
                    <li>قم بإنشاء حساب جديد أو تسجيل الدخول</li>
                    <li>ابحث عن الرحلات المتاحة حسب وجهتك</li>
                    <li>اختر الرحلة المناسبة لك</li>
                    <li>احجز المقعد أو المقاعد المطلوبة</li>
                    <li>تواصل مع السائق لتحديد نقطة الانطلاق</li>
                    <li>استمتع برحلة آمنة ومريحة</li>
                </ol>
            </div>
            
            <!-- للسائقين -->
            <div>
                <h3 style="color: var(--secondary-color); margin-bottom: 15px;">
                    <i class="fas fa-car"></i> للسائقين
                </h3>
                <ol style="line-height: 1.8; padding-right: 20px;">
                    <li>سجل كسائق في التطبيق</li>
                    <li>أضف معلومات سيارتك</li>
                    <li>أنشئ رحلة جديدة بالتفاصيل المطلوبة</li>
                    <li>انتظر حجوزات الركاب</li>
                    <li>تواصل مع الركاب لتنسيق الرحلة</li>
                    <li>قم بالرحلة واكسب دخلاً إضافياً</li>
                </ol>
            </div>
        </div>
    </div>
    
    <!-- الأسئلة الشائعة -->
    <div class="card" style="margin-bottom: 30px;">
        <h2 style="color: var(--primary-color); margin-bottom: 20px;">
            <i class="fas fa-question"></i> الأسئلة الشائعة
        </h2>
        
        <div style="space-y: 15px;">
            <details style="margin-bottom: 15px; padding: 15px; background-color: var(--light-sand); border-radius: 5px;">
                <summary style="font-weight: bold; cursor: pointer; color: var(--primary-color);">
                    هل التطبيق مجاني؟
                </summary>
                <p style="margin-top: 10px; line-height: 1.6;">
                    نعم، التطبيق مجاني تماماً للتحميل والاستخدام. تدفع فقط ثمن الرحلة للسائق.
                </p>
            </details>
            
            <details style="margin-bottom: 15px; padding: 15px; background-color: var(--light-sand); border-radius: 5px;">
                <summary style="font-weight: bold; cursor: pointer; color: var(--primary-color);">
                    كيف يمكنني ضمان أمان الرحلة؟
                </summary>
                <p style="margin-top: 10px; line-height: 1.6;">
                    جميع السائقين مسجلين بمعلومات شخصية كاملة، ويمكنك مراجعة تقييمات السائقين السابقة قبل الحجز.
                </p>
            </details>
            
            <details style="margin-bottom: 15px; padding: 15px; background-color: var(--light-sand); border-radius: 5px;">
                <summary style="font-weight: bold; cursor: pointer; color: var(--primary-color);">
                    ماذا لو احتجت لإلغاء الحجز؟
                </summary>
                <p style="margin-top: 10px; line-height: 1.6;">
                    يمكنك إلغاء الحجز من خلال التطبيق، ويُنصح بإبلاغ السائق مسبقاً بوقت كافٍ.
                </p>
            </details>
            
            <details style="margin-bottom: 15px; padding: 15px; background-color: var(--light-sand); border-radius: 5px;">
                <summary style="font-weight: bold; cursor: pointer; color: var(--primary-color);">
                    هل يمكنني حجز أكثر من مقعد؟
                </summary>
                <p style="margin-top: 10px; line-height: 1.6;">
                    نعم، يمكنك حجز عدة مقاعد في نفس الرحلة حسب المقاعد المتاحة.
                </p>
            </details>
        </div>
    </div>
    
    <!-- تواصل معنا -->
    <div class="card">
        <h2 style="color: var(--primary-color); margin-bottom: 20px;">
            <i class="fas fa-envelope"></i> تواصل معنا
        </h2>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
            <div style="text-align: center; padding: 20px;">
                <div style="font-size: 2rem; color: var(--secondary-color); margin-bottom: 10px;">
                    <i class="fas fa-envelope"></i>
                </div>
                <h4 style="margin-bottom: 10px;">البريد الإلكتروني</h4>
                <p>info@sahrawi.jo</p>
                <p>support@sahrawi.jo</p>
            </div>
            
            <div style="text-align: center; padding: 20px;">
                <div style="font-size: 2rem; color: var(--secondary-color); margin-bottom: 10px;">
                    <i class="fas fa-phone"></i>
                </div>
                <h4 style="margin-bottom: 10px;">الهاتف</h4>
                <p>+962 6 123 4567</p>
                <p>+962 79 123 4567</p>
            </div>
            
            <div style="text-align: center; padding: 20px;">
                <div style="font-size: 2rem; color: var(--secondary-color); margin-bottom: 10px;">
                    <i class="fas fa-map-marker-alt"></i>
                </div>
                <h4 style="margin-bottom: 10px;">العنوان</h4>
                <p>عمان، الأردن</p>
                <p>شارع الملك عبدالله الثاني</p>
            </div>
        </div>
        
        <div style="text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid var(--light-sand);">
            <p style="margin-bottom: 15px; font-size: 1.1rem;">
                هل أنت مستعد للانضمام إلى عائلة صحراوي؟
            </p>
            <?php if (!isLoggedIn()): ?>
            <a href="register.php" class="btn btn-primary" style="margin-left: 15px;">
                <i class="fas fa-user-plus"></i> انضم إلينا الآن
            </a>
            <?php endif; ?>
            <a href="customer.php" class="btn btn-outline">
                <i class="fas fa-search"></i> تصفح الرحلات
            </a>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

