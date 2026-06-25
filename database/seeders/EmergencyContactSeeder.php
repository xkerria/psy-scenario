<?php

namespace Database\Seeders;

use App\Models\EmergencyContact;
use Illuminate\Database\Seeder;

class EmergencyContactSeeder extends Seeder
{
    /**
     * @var array<int, array{name: string, phone: string, type: string, description: string|null, province: string|null, city: string|null}>
     */
    private array $contacts = [];

    public function run(): void
    {
        $this->seedNationalHotlines();
        $this->seedPsychologicalHotlines();
        $this->seedProvincialResources();
        $this->seedCityResources();

        foreach ($this->contacts as $index => $data) {
            EmergencyContact::query()->create([
                'region' => 'cn',
                'country' => '中国',
                'province' => $data['province'] ?? null,
                'city' => $data['city'] ?? null,
                'name' => $data['name'],
                'phone' => $data['phone'],
                'type' => $data['type'],
                'description' => $data['description'] ?? null,
                'sort_order' => $index,
                'is_active' => true,
            ]);
        }
    }

    private function seedNationalHotlines(): void
    {
        $this->contacts = array_merge($this->contacts, [
            ['name' => '公安报警', 'phone' => '110', 'type' => EmergencyContact::TYPE_HOTLINE, 'description' => '全国统一报警服务电话', 'province' => null, 'city' => null],
            ['name' => '医疗急救', 'phone' => '120', 'type' => EmergencyContact::TYPE_HOTLINE, 'description' => '全国统一急救服务电话', 'province' => null, 'city' => null],
            ['name' => '火警', 'phone' => '119', 'type' => EmergencyContact::TYPE_HOTLINE, 'description' => '全国统一火警电话', 'province' => null, 'city' => null],
            ['name' => '交通事故报警', 'phone' => '122', 'type' => EmergencyContact::TYPE_HOTLINE, 'description' => '全国统一交通事故报警电话', 'province' => null, 'city' => null],
            ['name' => '公共卫生公益热线', 'phone' => '12320', 'type' => EmergencyContact::TYPE_HOTLINE, 'description' => '国家卫健委设立的公共卫生咨询与投诉热线', 'province' => null, 'city' => null],
            ['name' => '妇女维权公益热线', 'phone' => '12338', 'type' => EmergencyContact::TYPE_HOTLINE, 'description' => '全国妇联设立的妇女维权服务热线', 'province' => null, 'city' => null],
            ['name' => '青少年服务台', 'phone' => '12355', 'type' => EmergencyContact::TYPE_HOTLINE, 'description' => '共青团中央设立的青少年心理咨询与法律援助热线', 'province' => null, 'city' => null],
            ['name' => '政务服务便民热线', 'phone' => '12345', 'type' => EmergencyContact::TYPE_HOTLINE, 'description' => '各级政府设立的政务服务与民生诉求热线', 'province' => null, 'city' => null],
            ['name' => '法律咨询服务热线', 'phone' => '12348', 'type' => EmergencyContact::TYPE_LEGAL, 'description' => '司法部设立的公共法律服务热线', 'province' => null, 'city' => null],
            ['name' => '残疾人服务热线', 'phone' => '12385', 'type' => EmergencyContact::TYPE_SOCIAL, 'description' => '中国残联设立的残疾人权益保障服务热线', 'province' => null, 'city' => null],
        ]);
    }

    private function seedPsychologicalHotlines(): void
    {
        $this->contacts = array_merge($this->contacts, [
            ['name' => '全国心理援助热线', 'phone' => '400-161-9995', 'type' => EmergencyContact::TYPE_PSYCHOLOGICAL, 'description' => '面向全国的心理危机干预与援助热线', 'province' => null, 'city' => null],
            ['name' => '希望24热线', 'phone' => '400-161-9995', 'type' => EmergencyContact::TYPE_PSYCHOLOGICAL, 'description' => '24小时生命教育与危机干预热线', 'province' => null, 'city' => null],
            ['name' => '北京心理危机研究与干预中心', 'phone' => '010-82951332', 'type' => EmergencyContact::TYPE_PSYCHOLOGICAL, 'description' => '国内最早成立的专业心理危机干预机构，24小时免费', 'province' => null, 'city' => null],
            ['name' => '中科院心理所心理健康应用中心', 'phone' => '010-64851198', 'type' => EmergencyContact::TYPE_PSYCHOLOGICAL, 'description' => '中国科学院心理研究所设立的心理健康服务机构', 'province' => null, 'city' => null],
            ['name' => '生命热线', 'phone' => '400-821-1215', 'type' => EmergencyContact::TYPE_PSYCHOLOGICAL, 'description' => '专业心理危机干预热线', 'province' => null, 'city' => null],
            ['name' => '红枫妇女心理热线', 'phone' => '010-88335672', 'type' => EmergencyContact::TYPE_PSYCHOLOGICAL, 'description' => '国内最早的妇女心理公益热线之一，专注妇女心理健康', 'province' => null, 'city' => null],
            ['name' => '北京同志中心心理热线', 'phone' => '400-018-3526', 'type' => EmergencyContact::TYPE_PSYCHOLOGICAL, 'description' => '为性少数群体提供心理支持与咨询服务', 'province' => null, 'city' => null],
            ['name' => '启明书社心理援助热线', 'phone' => '021-51688973', 'type' => EmergencyContact::TYPE_PSYCHOLOGICAL, 'description' => '面向全国的免费心理援助服务', 'province' => null, 'city' => null],
            ['name' => '彩虹暴力终结所', 'phone' => '400-116-6696', 'type' => EmergencyContact::TYPE_PSYCHOLOGICAL, 'description' => '为家庭暴力受害者提供心理支持与法律援助', 'province' => null, 'city' => null],
            ['name' => '春风应激干预服务中心', 'phone' => '400-886-6553', 'type' => EmergencyContact::TYPE_PSYCHOLOGICAL, 'description' => '专注于创伤后应激障碍（PTSD）的心理援助', 'province' => null, 'city' => null],
        ]);
    }

    private function seedProvincialResources(): void
    {
        $provinces = [
            ['name' => '北京市心理援助热线', 'phone' => '010-82951332', 'province' => '北京市'],
            ['name' => '北京市精神卫生中心', 'phone' => '010-82085305', 'province' => '北京市'],
            ['name' => '上海市心理援助热线', 'phone' => '021-12320-5', 'province' => '上海市'],
            ['name' => '上海市精神卫生中心', 'phone' => '021-64387250', 'province' => '上海市'],
            ['name' => '天津市心理援助热线', 'phone' => '022-88188858', 'province' => '天津市'],
            ['name' => '天津市安定医院', 'phone' => '022-88188186', 'province' => '天津市'],
            ['name' => '重庆市心理援助热线', 'phone' => '023-12320-1', 'province' => '重庆市'],
            ['name' => '重庆市精神卫生中心', 'phone' => '023-67500513', 'province' => '重庆市'],
            ['name' => '河北省心理援助热线', 'phone' => '0311-96312', 'province' => '河北省'],
            ['name' => '河北省精神卫生中心', 'phone' => '0312-5079215', 'province' => '河北省'],
            ['name' => '山西省心理援助热线', 'phone' => '0351-7080120', 'province' => '山西省'],
            ['name' => '山西省精神卫生中心', 'phone' => '0351-4431120', 'province' => '山西省'],
            ['name' => '内蒙古心理援助热线', 'phone' => '0471-12320-5', 'province' => '内蒙古自治区'],
            ['name' => '内蒙古精神卫生中心', 'phone' => '0471-4395428', 'province' => '内蒙古自治区'],
            ['name' => '辽宁省心理援助热线', 'phone' => '024-12320-3', 'province' => '辽宁省'],
            ['name' => '辽宁省精神卫生中心', 'phone' => '024-73950120', 'province' => '辽宁省'],
            ['name' => '吉林省心理援助热线', 'phone' => '0431-12320-6', 'province' => '吉林省'],
            ['name' => '吉林省精神卫生中心', 'phone' => '0431-81961275', 'province' => '吉林省'],
            ['name' => '黑龙江省心理援助热线', 'phone' => '0451-12320-3', 'province' => '黑龙江省'],
            ['name' => '黑龙江省精神卫生中心', 'phone' => '0451-82298463', 'province' => '黑龙江省'],
            ['name' => '江苏省心理援助热线', 'phone' => '025-12320-5', 'province' => '江苏省'],
            ['name' => '南京脑科医院心理危机干预中心', 'phone' => '025-83700011', 'province' => '江苏省'],
            ['name' => '浙江省心理援助热线', 'phone' => '0571-12320-3', 'province' => '浙江省'],
            ['name' => '浙江省立同德医院心理热线', 'phone' => '0571-85077302', 'province' => '浙江省'],
            ['name' => '安徽省心理援助热线', 'phone' => '0551-12320-3', 'province' => '安徽省'],
            ['name' => '安徽省精神卫生中心', 'phone' => '0551-63616120', 'province' => '安徽省'],
            ['name' => '福建省心理援助热线', 'phone' => '0591-12320-3', 'province' => '福建省'],
            ['name' => '福建省福州神经精神病防治院', 'phone' => '0591-87599642', 'province' => '福建省'],
            ['name' => '江西省心理援助热线', 'phone' => '0791-12320-3', 'province' => '江西省'],
            ['name' => '江西省精神卫生中心', 'phone' => '0791-87106160', 'province' => '江西省'],
            ['name' => '山东省心理援助热线', 'phone' => '0531-12320-3', 'province' => '山东省'],
            ['name' => '山东省精神卫生中心', 'phone' => '0531-86336722', 'province' => '山东省'],
            ['name' => '河南省心理援助热线', 'phone' => '0371-12320-3', 'province' => '河南省'],
            ['name' => '河南省精神卫生中心', 'phone' => '0373-3373983', 'province' => '河南省'],
            ['name' => '湖北省心理援助热线', 'phone' => '027-12320-3', 'province' => '湖北省'],
            ['name' => '武汉市精神卫生中心', 'phone' => '027-85844375', 'province' => '湖北省'],
            ['name' => '湖南省心理援助热线', 'phone' => '0731-12320-3', 'province' => '湖南省'],
            ['name' => '湖南省精神卫生中心', 'phone' => '0731-85232209', 'province' => '湖南省'],
            ['name' => '广东省心理援助热线', 'phone' => '020-12320-5', 'province' => '广东省'],
            ['name' => '广州市心理危机研究与干预中心', 'phone' => '020-81899120', 'province' => '广东省'],
            ['name' => '广西心理援助热线', 'phone' => '0771-12320-3', 'province' => '广西壮族自治区'],
            ['name' => '广西脑科医院', 'phone' => '0772-3136120', 'province' => '广西壮族自治区'],
            ['name' => '海南省心理援助热线', 'phone' => '0898-12320-3', 'province' => '海南省'],
            ['name' => '海南省安宁医院', 'phone' => '0898-66822430', 'province' => '海南省'],
            ['name' => '四川省心理援助热线', 'phone' => '028-12320-3', 'province' => '四川省'],
            ['name' => '华西医院心理卫生中心', 'phone' => '028-85422332', 'province' => '四川省'],
            ['name' => '贵州省心理援助热线', 'phone' => '0851-12320-3', 'province' => '贵州省'],
            ['name' => '贵州省精神卫生中心', 'phone' => '0851-86771423', 'province' => '贵州省'],
            ['name' => '云南省心理援助热线', 'phone' => '0871-12320-3', 'province' => '云南省'],
            ['name' => '云南省精神卫生中心', 'phone' => '0871-68311303', 'province' => '云南省'],
            ['name' => '西藏自治区心理援助热线', 'phone' => '0891-12320', 'province' => '西藏自治区'],
            ['name' => '西藏自治区精神卫生中心', 'phone' => '0891-6389136', 'province' => '西藏自治区'],
            ['name' => '陕西省心理援助热线', 'phone' => '029-12320-3', 'province' => '陕西省'],
            ['name' => '西安市精神卫生中心', 'phone' => '029-63609300', 'province' => '陕西省'],
            ['name' => '甘肃省心理援助热线', 'phone' => '0931-12320-3', 'province' => '甘肃省'],
            ['name' => '甘肃省精神卫生中心', 'phone' => '0931-4924920', 'province' => '甘肃省'],
            ['name' => '青海省心理援助热线', 'phone' => '0971-12320-3', 'province' => '青海省'],
            ['name' => '青海省精神卫生中心', 'phone' => '0971-8816564', 'province' => '青海省'],
            ['name' => '宁夏心理援助热线', 'phone' => '0951-12320-3', 'province' => '宁夏回族自治区'],
            ['name' => '宁夏精神卫生中心', 'phone' => '0951-2160713', 'province' => '宁夏回族自治区'],
            ['name' => '新疆心理援助热线', 'phone' => '0991-12320-3', 'province' => '新疆维吾尔自治区'],
            ['name' => '新疆精神卫生中心', 'phone' => '0991-2651114', 'province' => '新疆维吾尔自治区'],
        ];

        foreach ($provinces as $p) {
            $this->contacts[] = [
                'name' => $p['name'],
                'phone' => $p['phone'],
                'type' => EmergencyContact::TYPE_MEDICAL,
                'description' => "{$p['province']}官方设立的心理援助热线与精神卫生服务",
                'province' => $p['province'],
                'city' => null,
            ];
        }
    }

    private function seedCityResources(): void
    {
        $cities = [
            // 北京
            ['name' => '北京安定医院', 'phone' => '010-58303000', 'province' => '北京市', 'city' => '北京市'],
            ['name' => '北京回龙观医院心理援助', 'phone' => '010-62715511', 'province' => '北京市', 'city' => '北京市'],
            ['name' => '北京大学第六医院', 'phone' => '010-82801939', 'province' => '北京市', 'city' => '北京市'],
            // 上海
            ['name' => '上海精神卫生中心心理咨询门诊', 'phone' => '021-34773073', 'province' => '上海市', 'city' => '上海市'],
            ['name' => '上海心理健康热线', 'phone' => '021-63036522', 'province' => '上海市', 'city' => '上海市'],
            ['name' => '上海生命教育与危机干预热线', 'phone' => '021-51688973', 'province' => '上海市', 'city' => '上海市'],
            // 广州
            ['name' => '广州市精神病医院', 'phone' => '020-81891478', 'province' => '广东省', 'city' => '广州市'],
            ['name' => '广州市民政局精神病院', 'phone' => '020-86621554', 'province' => '广东省', 'city' => '广州市'],
            // 深圳
            ['name' => '深圳市心理危机干预中心', 'phone' => '0755-25629459', 'province' => '广东省', 'city' => '深圳市'],
            ['name' => '深圳康宁医院急性干预科', 'phone' => '0755-25506566', 'province' => '广东省', 'city' => '深圳市'],
            // 成都
            ['name' => '成都市精神卫生中心', 'phone' => '028-87528604', 'province' => '四川省', 'city' => '成都市'],
            ['name' => '成都市心理援助热线', 'phone' => '028-87577510', 'province' => '四川省', 'city' => '成都市'],
            // 武汉
            ['name' => '武汉市心理援助热线', 'phone' => '027-85844666', 'province' => '湖北省', 'city' => '武汉市'],
            ['name' => '武汉市精神卫生中心二七院区', 'phone' => '027-82281722', 'province' => '湖北省', 'city' => '武汉市'],
            // 杭州
            ['name' => '杭州市心理援助热线', 'phone' => '0571-85029595', 'province' => '浙江省', 'city' => '杭州市'],
            ['name' => '杭州市第七人民医院心理危机干预中心', 'phone' => '0571-85167136', 'province' => '浙江省', 'city' => '杭州市'],
            // 南京
            ['name' => '南京市心理援助热线', 'phone' => '025-83712977', 'province' => '江苏省', 'city' => '南京市'],
            ['name' => '南京脑科医院抑郁症专病门诊', 'phone' => '025-82296364', 'province' => '江苏省', 'city' => '南京市'],
            // 天津
            ['name' => '天津市心理援助热线', 'phone' => '022-88188239', 'province' => '天津市', 'city' => '天津市'],
            ['name' => '天津市安康医院', 'phone' => '022-26390886', 'province' => '天津市', 'city' => '天津市'],
            // 重庆
            ['name' => '重庆精神卫生中心歌乐山院区', 'phone' => '023-65501004', 'province' => '重庆市', 'city' => '重庆市'],
            ['name' => '重庆市心理卫生中心', 'phone' => '023-89075515', 'province' => '重庆市', 'city' => '重庆市'],
            // 西安
            ['name' => '西安市心理援助热线', 'phone' => '029-63609300', 'province' => '陕西省', 'city' => '西安市'],
            // 长沙
            ['name' => '长沙市心理援助热线', 'phone' => '0731-85501076', 'province' => '湖南省', 'city' => '长沙市'],
            ['name' => '湖南省脑科医院', 'phone' => '0731-85232209', 'province' => '湖南省', 'city' => '长沙市'],
            // 郑州
            ['name' => '郑州市心理援助热线', 'phone' => '0371-67176120', 'province' => '河南省', 'city' => '郑州市'],
            // 济南
            ['name' => '济南市心理援助热线', 'phone' => '0531-12345', 'province' => '山东省', 'city' => '济南市'],
            ['name' => '山东省精神卫生中心门诊部', 'phone' => '0531-86336632', 'province' => '山东省', 'city' => '济南市'],
            // 沈阳
            ['name' => '沈阳市心理援助热线', 'phone' => '024-23813000', 'province' => '辽宁省', 'city' => '沈阳市'],
            // 哈尔滨
            ['name' => '哈尔滨市心理援助热线', 'phone' => '0451-82480130', 'province' => '黑龙江省', 'city' => '哈尔滨市'],
            // 昆明
            ['name' => '昆明市心理援助热线', 'phone' => '0871-64111234', 'province' => '云南省', 'city' => '昆明市'],
            // 合肥
            ['name' => '合肥市心理援助热线', 'phone' => '0551-63616120', 'province' => '安徽省', 'city' => '合肥市'],
            // 福州
            ['name' => '福州市心理援助热线', 'phone' => '0591-85666662', 'province' => '福建省', 'city' => '福州市'],
            // 南昌
            ['name' => '南昌市心理援助热线', 'phone' => '0791-86870664', 'province' => '江西省', 'city' => '南昌市'],
            // 石家庄
            ['name' => '石家庄市心理援助热线', 'phone' => '0311-68052952', 'province' => '河北省', 'city' => '石家庄市'],
            // 太原
            ['name' => '太原市心理援助热线', 'phone' => '0351-4639120', 'province' => '山西省', 'city' => '太原市'],
            // 呼和浩特
            ['name' => '呼和浩特市心理援助热线', 'phone' => '0471-3596120', 'province' => '内蒙古自治区', 'city' => '呼和浩特市'],
            // 长春
            ['name' => '长春市心理援助热线', 'phone' => '0431-89685000', 'province' => '吉林省', 'city' => '长春市'],
            // 贵阳
            ['name' => '贵阳市心理援助热线', 'phone' => '0851-86821206', 'province' => '贵州省', 'city' => '贵阳市'],
            // 兰州
            ['name' => '兰州市心理援助热线', 'phone' => '0931-4630700', 'province' => '甘肃省', 'city' => '兰州市'],
            // 西宁
            ['name' => '西宁市心理援助热线', 'phone' => '0971-8143373', 'province' => '青海省', 'city' => '西宁市'],
            // 银川
            ['name' => '银川市心理援助热线', 'phone' => '0951-8502982', 'province' => '宁夏回族自治区', 'city' => '银川市'],
            // 乌鲁木齐
            ['name' => '乌鲁木齐市心理援助热线', 'phone' => '0991-2651392', 'province' => '新疆维吾尔自治区', 'city' => '乌鲁木齐市'],
            // 海口
            ['name' => '海口市心理援助热线', 'phone' => '0898-65348676', 'province' => '海南省', 'city' => '海口市'],
            // 南宁
            ['name' => '南宁市心理援助热线', 'phone' => '0771-3297136', 'province' => '广西壮族自治区', 'city' => '南宁市'],
            // 拉萨
            ['name' => '拉萨市心理援助热线', 'phone' => '0891-6377958', 'province' => '西藏自治区', 'city' => '拉萨市'],
            // 苏州
            ['name' => '苏州市心理援助热线', 'phone' => '0512-65792000', 'province' => '江苏省', 'city' => '苏州市'],
            // 宁波
            ['name' => '宁波市心理援助热线', 'phone' => '0574-87368059', 'province' => '浙江省', 'city' => '宁波市'],
            // 厦门
            ['name' => '厦门市心理援助热线', 'phone' => '0592-5395159', 'province' => '福建省', 'city' => '厦门市'],
            // 青岛
            ['name' => '青岛市心理援助热线', 'phone' => '0532-85669120', 'province' => '山东省', 'city' => '青岛市'],
            // 大连
            ['name' => '大连市心理援助热线', 'phone' => '0411-84689595', 'province' => '辽宁省', 'city' => '大连市'],
            // 无锡
            ['name' => '无锡市心理援助热线', 'phone' => '0510-88000999', 'province' => '江苏省', 'city' => '无锡市'],
            // 佛山
            ['name' => '佛山市心理援助热线', 'phone' => '0757-86280880', 'province' => '广东省', 'city' => '佛山市'],
            // 东莞
            ['name' => '东莞市心理援助热线', 'phone' => '0769-22113311', 'province' => '广东省', 'city' => '东莞市'],
        ];

        foreach ($cities as $c) {
            $this->contacts[] = [
                'name' => $c['name'],
                'phone' => $c['phone'],
                'type' => EmergencyContact::TYPE_MEDICAL,
                'description' => "{$c['province']}{$c['city']}心理援助与精神卫生专业机构",
                'province' => $c['province'],
                'city' => $c['city'],
            ];
        }
    }
}
