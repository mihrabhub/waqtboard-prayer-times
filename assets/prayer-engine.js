/*!
 * Mihrab Prayer engine — https://github.com/mihrabhub/mihrab-prayer
 * Copyright (c) 2026 MihrabHub - https://mihrabhub.com
 * This Source Code Form is subject to the terms of the Mozilla Public License, v. 2.0.
 * If a copy of the MPL was not distributed with this file, You can obtain one at https://mozilla.org/MPL/2.0/.
 * This file is NOT under the GPL that covers the rest of the plugin; see COPYING.md.
 */
'use strict';
(() => {
const defs = {}, cache = {};
const require = (n) => { n = n.replace('./', ''); if (!(n in cache)) { const m = { exports: {} }; cache[n] = m.exports; defs[n](m, m.exports); cache[n] = m.exports; } return cache[n]; };
defs['calibrated-rules.json'] = (m) => { m.exports = {
  "generatedAt": "2026-12-21T20:52:52.000Z",
  "source": "Mihrab 23-Country Sunni Calibration Study (Pure Physical USNO Equations — Zero Full-Year Tables)",
  "countries": {
    "MA": {
      "code": "MA",
      "arabicName": "المملكة المغربية",
      "flag": "🇲🇦",
      "group": "priority",
      "authority": "وزارة الأوقاف والشؤون الإسلامية (habous.gov.ma)",
      "seasonalBadge": "خريف وبداية شتاء (أكتوبر–ديسمبر 2026)",
      "dateRange": "2026-10-01 .. 2026-12-31",
      "uniqueDatesCount": 92,
      "tzNote": "التوقيت القانوني GMT+0 (مرسوم 2.26.530 منذ 2026-09-20)",
      "fixedTimeZone": "Etc/UTC",
      "rule": {
        "fajrAngle": 19.05,
        "ishaSpec": {
          "angle": 17
        },
        "ishaLabel": "17°",
        "madhab": "shafi",
        "elevMode": "ma_habous",
        "elevLabelAr": "انخفاض الأفق حسب ارتفاع المدينة في جدول الوزارة (شروق 0.0321°·√h هندسي · مغرب 0.049°·h^0.43)",
        "rounding": "nearest",
        "roundingLabelAr": "أقرب دقيقة، مع إزاحة ثابتة لكل صلاة",
        "offsets": {
          "fajr": -0.25,
          "sunrise": -1.23,
          "dhuhr": 5,
          "asr": 0.25,
          "maghrib": 2.01,
          "isha": 0
        },
        "elevationGrid": {
          "file": "ma-srtm-elevation.bin",
          "lat0": 21.0,
          "lng0": -18.0,
          "step": 0.025,
          "rows": 600,
          "cols": 680,
          "unitM": 50,
          "radiusKm": 2
        }
      },
      "studyMetrics": {
        "studyCitiesCount": 124,
        "referencePoints": "villes.json (fm6oa.org/prieres): الإحداثيات والارتفاعات التي تعتمدها الوزارة",
        "totalCityDays": 11408,
        "holdoutWithin1Pct": 98.78,
        "afterExceptionsWithin1Pct": 98.82,
        "exactPct": 82.7,
        "maxAbs": 3,
        "strictCitiesPass": 113,
        "totalStudyCities": 124,
        "exceptionCount": 0,
        "allSixWithin1DaysPct": 95.0,
        "elevationSource": "SRTM grid: highest terrain within 2 km, rounded up to 50 m (SRTM data courtesy of NASA/USGS)"
      },
      "exceptions": []
    },
    "AE": {
      "code": "AE",
      "arabicName": "الإمارات العربية المتحدة",
      "flag": "🇦🇪",
      "group": "priority",
      "authority": "الهيئة العامة للشؤون الإسلامية والأوقاف والزكاة (awqaf.gov.ae)",
      "seasonalBadge": "4 فصول كاملة + رمضان + تدقيق سنوي (12 شهراً)",
      "dateRange": "2025-01-01 .. 2027-12-31",
      "uniqueDatesCount": 365,
      "tzNote": null,
      "fixedTimeZone": null,
      "rule": {
        "fajrAngle": 18.2,
        "ishaSpec": {
          "angle": 18.2
        },
        "ishaLabel": "18.2°",
        "madhab": "shafi",
        "elevMode": "uae_terrain_almanac",
        "elevLabelAr": "انحدار الأرصاد الإماراتي المتدرج (0.88′–1.76′√h)",
        "rounding": "floor",
        "roundingLabelAr": "اقتطاع للأسفل (Floor)",
        "offsets": {
          "fajr": 1,
          "sunrise": -2,
          "dhuhr": 3,
          "asr": 1,
          "maghrib": 3,
          "isha": 0
        }
      },
      "studyMetrics": {
        "studyCitiesCount": 22,
        "geoCitiesCount": 48,
        "totalCityDays": 4809,
        "holdoutWithin1Pct": 94.66,
        "afterExceptionsWithin1Pct": 99.75,
        "mae": 0.32,
        "maxAbs": 2,
        "strictCitiesPass": 20,
        "totalStudyCities": 22,
        "exceptionCount": 7
      },
      "exceptions": [
        {
          "cityId": "AE_50497",
          "officialName": "مسافي رأس الخيمة",
          "geoCity": "Masafi (Mountain)",
          "lat": 25.3106,
          "lng": 56.1631,
          "elevationM": 445,
          "localDeltaOffsets": {
            "fajr": 1,
            "sunrise": 0,
            "dhuhr": 0,
            "asr": 0,
            "maghrib": 0,
            "isha": 0
          },
          "mergedOffsets": {
            "fajr": 2,
            "sunrise": -2,
            "dhuhr": 3,
            "asr": 1,
            "maghrib": 3,
            "isha": 0
          },
          "beforeWithin1Pct": 98.63,
          "afterWithin1Pct": 100,
          "fixedTo1Min": true
        },
        {
          "cityId": "AE_50528",
          "officialName": "جزيرة دلما",
          "geoCity": "Dalma Island",
          "lat": 24.494,
          "lng": 52.309,
          "elevationM": 25,
          "localDeltaOffsets": {
            "fajr": 0,
            "sunrise": 1,
            "dhuhr": 0,
            "asr": 0,
            "maghrib": -1,
            "isha": 0
          },
          "mergedOffsets": {
            "fajr": 1,
            "sunrise": -1,
            "dhuhr": 3,
            "asr": 1,
            "maghrib": 2,
            "isha": 0
          },
          "beforeWithin1Pct": 100,
          "afterWithin1Pct": 100,
          "fixedTo1Min": true
        },
        {
          "cityId": "AE_50542",
          "officialName": "ليوا",
          "geoCity": "Liwa",
          "lat": 23.133,
          "lng": 53.767,
          "elevationM": 114,
          "localDeltaOffsets": {
            "fajr": 0,
            "sunrise": 0,
            "dhuhr": -1,
            "asr": 0,
            "maghrib": 0,
            "isha": -1
          },
          "mergedOffsets": {
            "fajr": 1,
            "sunrise": -2,
            "dhuhr": 2,
            "asr": 1,
            "maghrib": 3,
            "isha": -1
          },
          "beforeWithin1Pct": 96.67,
          "afterWithin1Pct": 100,
          "fixedTo1Min": true
        },
        {
          "cityId": "AE_50564",
          "officialName": "السلع",
          "geoCity": "Al Sila",
          "lat": 24.064,
          "lng": 51.771,
          "elevationM": 26,
          "localDeltaOffsets": {
            "fajr": 0,
            "sunrise": 1,
            "dhuhr": 0,
            "asr": 0,
            "maghrib": -1,
            "isha": 0
          },
          "mergedOffsets": {
            "fajr": 1,
            "sunrise": -1,
            "dhuhr": 3,
            "asr": 1,
            "maghrib": 2,
            "isha": 0
          },
          "beforeWithin1Pct": 71.78,
          "afterWithin1Pct": 100,
          "fixedTo1Min": true
        },
        {
          "cityId": "AE_50141",
          "officialName": "العين",
          "geoCity": "العين",
          "lat": 24.2075,
          "lng": 55.7447,
          "elevationM": 275,
          "localDeltaOffsets": {
            "fajr": -1,
            "sunrise": -1,
            "dhuhr": 0,
            "asr": 0,
            "maghrib": 0,
            "isha": 0
          },
          "mergedOffsets": {
            "fajr": 0,
            "sunrise": -3,
            "dhuhr": 3,
            "asr": 1,
            "maghrib": 3,
            "isha": 0
          },
          "beforeWithin1Pct": 73.7,
          "afterWithin1Pct": 100,
          "fixedTo1Min": true
        },
        {
          "cityId": "AE_50512",
          "officialName": "دبا الفجيرة",
          "geoCity": "دبا الفجيرة",
          "lat": 25.59246,
          "lng": 56.26176,
          "elevationM": 20,
          "localDeltaOffsets": {
            "fajr": 0,
            "sunrise": 0,
            "dhuhr": -1,
            "asr": 0,
            "maghrib": 0,
            "isha": -1
          },
          "mergedOffsets": {
            "fajr": 1,
            "sunrise": -2,
            "dhuhr": 2,
            "asr": 1,
            "maghrib": 3,
            "isha": -1
          },
          "beforeWithin1Pct": 98.9,
          "afterWithin1Pct": 100,
          "fixedTo1Min": true
        },
        {
          "cityId": "awqaf_50527",
          "officialName": "جزيرة ياس",
          "geoCity": "جزيرة ياس",
          "lat": 24.497,
          "lng": 54.603,
          "elevationM": 6,
          "localDeltaOffsets": {
            "fajr": 0,
            "sunrise": 0,
            "dhuhr": 1,
            "asr": 1,
            "maghrib": 1,
            "isha": 1
          },
          "mergedOffsets": {
            "fajr": 1,
            "sunrise": -2,
            "dhuhr": 4,
            "asr": 2,
            "maghrib": 4,
            "isha": 1
          },
          "beforeWithin1Pct": 91.78,
          "afterWithin1Pct": 100,
          "fixedTo1Min": true
        }
      ]
    },
    "JO": {
      "code": "JO",
      "arabicName": "المملكة الأردنية الهاشمية",
      "flag": "🇯🇴",
      "group": "priority",
      "authority": "وزارة الأوقاف والشؤون والمقدسات الإسلامية الأردنية (التقويم السنوي الكامل 2026 — 16 منطقة × 365 يوماً) بالتعاون مع مركز الفلك الدولي",
      "seasonalBadge": "سنة كاملة (365 يوماً · 16 منطقة)",
      "dateRange": "2026-01-01 .. 2026-12-31",
      "uniqueDatesCount": 365,
      "tzNote": "توقيت الأردن الدائم UTC+3 (Asia/Amman) طوال العام منذ أكتوبر 2022",
      "fixedTimeZone": "Asia/Amman",
      "rule": {
        "fajrAngle": 18,
        "ishaSpec": {
          "angle": 18
        },
        "ishaLabel": "18.0°",
        "madhab": "shafi",
        "elevMode": "jo_iac_horizon",
        "elevLabelAr": "انحدار أفق الأردن المعاير (10′ + 2.20′√h) + انكسار العصر (Bennett)",
        "rounding": "nearest",
        "roundingLabelAr": "أقرب دقيقة (Nearest)",
        "offsets": {
          "fajr": 0,
          "sunrise": 0,
          "dhuhr": 0,
          "asr": 0,
          "maghrib": 0,
          "isha": 0
        }
      },
      "studyMetrics": {
        "studyCitiesCount": 16,
        "geoCitiesCount": 35,
        "totalCityDays": 5840,
        "holdoutWithin1Pct": 90.82,
        "afterExceptionsWithin1Pct": 100,
        "mae": 0.252,
        "maxAbs": 1,
        "strictCitiesPass": 16,
        "totalStudyCities": 16,
        "exceptionCount": 5
      },
      "exceptions": [
        {
          "cityId": "aqaba",
          "officialName": "العقبة",
          "geoCity": "Aqaba",
          "lat": 29.532,
          "lng": 35.0063,
          "elevationM": 38,
          "localDeltaOffsets": {
            "fajr": 0,
            "sunrise": -1,
            "dhuhr": 0,
            "asr": 0,
            "maghrib": 2,
            "isha": 0
          },
          "mergedOffsets": {
            "fajr": 0,
            "sunrise": -1,
            "dhuhr": 0,
            "asr": 0,
            "maghrib": 2,
            "isha": 0
          },
          "beforeWithin1Pct": 13.15,
          "afterWithin1Pct": 100,
          "fixedTo1Min": true
        },
        {
          "cityId": "geo_248875",
          "officialName": "جرش",
          "geoCity": "Jarash",
          "lat": 32.28082,
          "lng": 35.89929,
          "elevationM": 620,
          "maxRadiusDeg": 0.04,
          "localDeltaOffsets": {
            "fajr": 0,
            "sunrise": -1,
            "dhuhr": 0,
            "asr": 0,
            "maghrib": 1,
            "isha": 0
          },
          "mergedOffsets": {
            "fajr": 0,
            "sunrise": -1,
            "dhuhr": 0,
            "asr": 0,
            "maghrib": 1,
            "isha": 0
          },
          "beforeWithin1Pct": 46.85,
          "afterWithin1Pct": 100,
          "fixedTo1Min": true
        },
        {
          "cityId": "geo_250198",
          "officialName": "الطفيلة",
          "geoCity": "At Tafilah",
          "lat": 30.83752,
          "lng": 35.60442,
          "elevationM": 1023,
          "localDeltaOffsets": {
            "fajr": 0,
            "sunrise": -1,
            "dhuhr": 0,
            "asr": 0,
            "maghrib": 1,
            "isha": 0
          },
          "mergedOffsets": {
            "fajr": 0,
            "sunrise": -1,
            "dhuhr": 0,
            "asr": 0,
            "maghrib": 1,
            "isha": 0
          },
          "beforeWithin1Pct": 93.15,
          "afterWithin1Pct": 100,
          "fixedTo1Min": true
        },
        {
          "cityId": "zarqa",
          "officialName": "الزرقاء",
          "geoCity": "Zarqa",
          "lat": 32.0728,
          "lng": 36.088,
          "elevationM": 613,
          "localDeltaOffsets": {
            "fajr": 0,
            "sunrise": 0,
            "dhuhr": 1,
            "asr": 1,
            "maghrib": 1,
            "isha": 1
          },
          "mergedOffsets": {
            "fajr": 0,
            "sunrise": 0,
            "dhuhr": 1,
            "asr": 1,
            "maghrib": 1,
            "isha": 1
          },
          "beforeWithin1Pct": 29.86,
          "afterWithin1Pct": 100,
          "fixedTo1Min": true
        },
        {
          "cityId": "geo_248370",
          "officialName": "مأدبا",
          "geoCity": "Madaba",
          "lat": 31.71599,
          "lng": 35.79392,
          "elevationM": 789,
          "localDeltaOffsets": {
            "fajr": -1,
            "sunrise": -1,
            "dhuhr": 0,
            "asr": 0,
            "maghrib": 0,
            "isha": 0
          },
          "mergedOffsets": {
            "fajr": -1,
            "sunrise": -1,
            "dhuhr": 0,
            "asr": 0,
            "maghrib": 0,
            "isha": 0
          },
          "beforeWithin1Pct": 61.64,
          "afterWithin1Pct": 100,
          "fixedTo1Min": true
        }
      ]
    },
    "OM": {
      "code": "OM",
      "arabicName": "سلطنة عُمان",
      "flag": "🇴🇲",
      "group": "arab",
      "authority": "وزارة الأوقاف والشؤون الدينية العُمانية (mara.gov.om)",
      "seasonalBadge": "سنة كاملة 2026 (28 مدينة + الجبل الأخضر)",
      "dateRange": "2026-01-01 .. 2026-12-31",
      "uniqueDatesCount": 365,
      "tzNote": "توقيت موحّد UTC+4 طوال العام (بلا توقيت صيفي)",
      "fixedTimeZone": null,
      "rule": {
        "fajrAngle": 18,
        "ishaSpec": {
          "angle": 18
        },
        "ishaLabel": "18.0°",
        "madhab": "shafi",
        "elevMode": "sea",
        "elevLabelAr": "مستوى البحر (0م — حتى سيق 1,960م)",
        "rounding": "nearest",
        "roundingLabelAr": "أقرب دقيقة (Nearest)",
        "ephemUtc0h": true,
        "offsets": {
          "fajr": 0,
          "sunrise": 0,
          "dhuhr": 5,
          "asr": 5,
          "maghrib": 5,
          "isha": 0
        }
      },
      "studyMetrics": {
        "studyCitiesCount": 28,
        "cleanCitiesCount": 27,
        "geoCitiesCount": 33,
        "totalCityDays": 10220,
        "cleanCityDays": 9855,
        "holdoutWithin1Pct": 100,
        "afterExceptionsWithin1Pct": 100,
        "exact0Pct": 93.09,
        "mae": 0.0691,
        "maxAbs": 1,
        "strictCitiesPass": 27,
        "totalStudyCities": 27,
        "exceptionCount": 0
      },
      "exceptions": []
    },
    "SA": {
      "code": "SA",
      "arabicName": "المملكة العربية السعودية",
      "flag": "🇸🇦",
      "group": "arab",
      "locked": true,
      "lockedAt": "2026-11-19",
      "lockPolicy": "FROZEN — Verified 2024–2027 (34 cities: 14 studied + 20 blind, 16,524 city-days, 4 Ramadans). Do NOT modify rule, offsets, elevMode, or exceptions. Timezone handling is isolated on a separate track.",
      "authority": "تقويم أم القرى الرسمي (ummulqura.org.sa)",
      "seasonalBadge": "4 سنوات (2024–2027) + 4 رمضانات · مُثبّتة نهائياً",
      "dateRange": "2024-03-01 .. 2027-10-31",
      "uniqueDatesCount": 150,
      "tzNote": "العشاء +90د و+120د في رمضان تلقائياً",
      "fixedTimeZone": null,
      "rule": {
        "fajrAngle": 18.5,
        "ishaSpec": {
          "minutes": 90,
          "ramadanMinutes": 120
        },
        "ishaLabel": "90m (120m Ram)",
        "madhab": "shafi",
        "elevMode": "sea",
        "elevLabelAr": "مستوى البحر (0م)",
        "rounding": "assabile_safe",
        "roundingLabelAr": "تقريب أمان (Floor للشروق / Ceil للصلوات)",
        "offsets": {
          "fajr": 0,
          "sunrise": 0,
          "dhuhr": 0,
          "asr": 0,
          "maghrib": 0,
          "isha": 0
        }
      },
      "studyMetrics": {
        "studyCitiesCount": 14,
        "geoCitiesCount": 100,
        "totalCityDays": 2100,
        "holdoutWithin1Pct": 100,
        "afterExceptionsWithin1Pct": 100,
        "mae": 0.11,
        "maxAbs": 1,
        "strictCitiesPass": 14,
        "totalStudyCities": 14,
        "exceptionCount": 0
      },
      "exceptions": []
    },
    "EG": {
      "code": "EG",
      "arabicName": "جمهورية مصر العربية",
      "flag": "🇪🇬",
      "group": "arab",
      "authority": "الهيئة المصرية العامة للمساحة (esa.gov.eg)",
      "seasonalBadge": "سنة كاملة 2026 (77 مدينة · 28,105 يوماً)",
      "dateRange": "2026-01-01 .. 2026-12-31",
      "uniqueDatesCount": 365,
      "tzNote": "التوقيت الصيفي (UTC+3 آخر جمعة أبريل ← آخر خميس أكتوبر)؛ لا قواعد خاصة لرمضان",
      "fixedTimeZone": null,
      "rule": {
        "fajrAngle": 19.5,
        "ishaSpec": {
          "angle": 17.5
        },
        "ishaLabel": "17.5°",
        "madhab": "shafi",
        "elevMode": "eg_esa_horizon",
        "elevLabelAr": "أفق المساحة المصرية (-50.6′ بحري بلا ارتفاع + فيء الزوال الحقيقي)",
        "rounding": "nearest",
        "roundingLabelAr": "أقرب دقيقة (Nearest)",
        "offsets": {
          "fajr": 0,
          "sunrise": 0,
          "dhuhr": 0,
          "asr": 0,
          "maghrib": 0,
          "isha": 0
        }
      },
      "studyMetrics": {
        "studyCitiesCount": 49,
        "geoCitiesCount": 235,
        "totalCityDays": 17885,
        "holdoutWithin1Pct": 99.22,
        "afterExceptionsWithin1Pct": 100,
        "mae": 0.082,
        "maxAbs": 1,
        "strictCitiesPass": 49,
        "totalStudyCities": 49,
        "exceptionCount": 3
      },
      "exceptions": [
        {
          "cityId": "EG_الخارجة",
          "officialName": "الخارجة",
          "geoCity": "Al Kharjah",
          "lat": 25.45101,
          "lng": 30.54653,
          "elevationM": 82,
          "maxRadiusDeg": 0.25,
          "reason": "ESA official survey meridian for Kharga is 30.262°E vs GPS 30.547°E (+1.14m uniform across all 6 prayers); fixes broken Nov-2026 [1,0,2,1,1,1] hack.",
          "localDeltaOffsets": {
            "fajr": 1,
            "sunrise": 1,
            "dhuhr": 1,
            "asr": 1,
            "maghrib": 1,
            "isha": 1
          },
          "mergedOffsets": {
            "fajr": 1,
            "sunrise": 1,
            "dhuhr": 1,
            "asr": 1,
            "maghrib": 1,
            "isha": 1
          },
          "beforeWithin1Pct": 89.32,
          "afterWithin1Pct": 100,
          "fixedTo1Min": true
        },
        {
          "cityId": "EG_رأس_غارب",
          "officialName": "راس غارب",
          "geoCity": "Ras Gharib",
          "lat": 28.3583,
          "lng": 33.0783,
          "elevationM": 11,
          "maxRadiusDeg": 0.15,
          "reason": "ESA official survey meridian for Ras Gharib is 33.336°E vs GPS 33.078°E (-1.03m uniform across all 6 prayers); zero neighbors within 0.45°.",
          "localDeltaOffsets": {
            "fajr": -1,
            "sunrise": -1,
            "dhuhr": -1,
            "asr": -1,
            "maghrib": -1,
            "isha": -1
          },
          "mergedOffsets": {
            "fajr": -1,
            "sunrise": -1,
            "dhuhr": -1,
            "asr": -1,
            "maghrib": -1,
            "isha": -1
          },
          "beforeWithin1Pct": 72.05,
          "afterWithin1Pct": 100,
          "fixedTo1Min": true
        },
        {
          "cityId": "EG_المحلة_الكبرى",
          "officialName": "المحلة الكبرى",
          "geoCity": "Al Mahallah al Kubra",
          "lat": 30.97063,
          "lng": 31.1669,
          "elevationM": 16,
          "maxRadiusDeg": 0.045,
          "reason": "ESA official Gharbia meridian for El-Mahalla is 30.947°E vs GPS 31.167°E (+0.88m uniform across all 6 prayers); tight 0.045° radius protects Samannud (0.074°).",
          "localDeltaOffsets": {
            "fajr": 1,
            "sunrise": 1,
            "dhuhr": 1,
            "asr": 1,
            "maghrib": 1,
            "isha": 1
          },
          "mergedOffsets": {
            "fajr": 1,
            "sunrise": 1,
            "dhuhr": 1,
            "asr": 1,
            "maghrib": 1,
            "isha": 1
          },
          "beforeWithin1Pct": 100,
          "afterWithin1Pct": 100,
          "fixedTo1Min": true
        }
      ]
    },
    "TN": {
      "code": "TN",
      "arabicName": "الجمهورية التونسية",
      "flag": "🇹🇳",
      "group": "arab",
      "authority": "المعهد الوطني للرصد الجوي (INM / meteo.tn) — سياسة 2027+ المحدّثة",
      "seasonalBadge": "سنة كاملة + 24 ولاية (2025–2027)",
      "dateRange": "2027-01-01 .. 2027-12-31 (مُقارن مع 2024–2026)",
      "uniqueDatesCount": 365,
      "tzNote": "توقيت موحّد UTC+1 طوال العام (بلا توقيت صيفي منذ 2009)",
      "sunriseNote": "الشروق (Sunrise) يعتمد على الحساب الفلكي البحت (لم يتم إسناد الشروق لمصدر رسمي معين لأن واجهة المعهد الوطني للرصد الجوي تنشر الصلوات الخمس فقط).",
      "fixedTimeZone": null,
      "rule": {
        "fajrAngle": 18,
        "ishaSpec": {
          "angle": 18
        },
        "ishaLabel": "18.0°",
        "madhab": "shafi",
        "elevMode": "usno_geom",
        "elevLabelAr": "انحدار هندسي للأفق فقط (USNO — دون انحدار الشفق)",
        "rounding": "nearest",
        "roundingLabelAr": "أقرب دقيقة (Nearest)",
        "offsets": {
          "fajr": 0,
          "sunrise": 0,
          "dhuhr": 7,
          "asr": 0,
          "maghrib": 2,
          "isha": 0
        }
      },
      "studyMetrics": {
        "studyCitiesCount": 31,
        "geoCitiesCount": 130,
        "totalCityDays": 5680,
        "multiYearAuditCityDays": 11600,
        "holdoutWithin1Pct": 100,
        "afterExceptionsWithin1Pct": 100,
        "exact0Pct": 88.18,
        "mae": 0.1182,
        "maxAbs": 1,
        "strictCitiesPass": 31,
        "totalStudyCities": 31,
        "exceptionCount": 0
      },
      "exceptions": []
    },
    "QA": {
      "code": "QA",
      "arabicName": "دولة قطر",
      "flag": "🇶🇦",
      "group": "arab",
      "authority": "دار التقويم القطري (qatarch.com)",
      "seasonalBadge": "4 فصول + رمضانا 1447 و1448هـ (118 يوماً + 3 مناطق عمياء)",
      "dateRange": "2026-02-18 .. 2027-03-08",
      "uniqueDatesCount": 147,
      "tzNote": "العشاء +90د ثابتة طوال العام؛ احتياط إفطار رمضان +1د على المغرب (تلقائياً)",
      "fixedTimeZone": null,
      "rule": {
        "fajrAngle": 18,
        "ishaSpec": {
          "minutes": 90
        },
        "ishaLabel": "90m (ثابتة +1د مغرب رمضان)",
        "madhab": "shafi",
        "elevMode": "sea",
        "elevLabelAr": "مستوى البحر (0م)",
        "rounding": "nearest",
        "roundingLabelAr": "أقرب دقيقة (Nearest)",
        "ramadanMaghribExtraMin": 1,
        "offsets": {
          "fajr": -1,
          "sunrise": 0,
          "dhuhr": 1,
          "asr": 1,
          "maghrib": 2,
          "isha": 2
        }
      },
      "studyMetrics": {
        "studyCitiesCount": 4,
        "geoCitiesCount": 21,
        "totalCityDays": 382,
        "holdoutWithin1Pct": 100,
        "afterExceptionsWithin1Pct": 100,
        "mae": 0.083,
        "maxAbs": 1,
        "strictCitiesPass": 4,
        "totalStudyCities": 4,
        "exceptionCount": 3
      },
      "exceptions": [
        {
          "cityId": "QA_الشمال",
          "officialName": "الشمال",
          "geoCity": "Madinat ash Shamal",
          "lat": 26.129,
          "lng": 51.201,
          "elevationM": 7,
          "maxRadiusDeg": 0.14,
          "reason": "QCH outer-region official strip computes Al Shamal with pure 18.0° Fajr (0m) and Sunset +1m instead of Doha's East-Coast (-1m/+2m) envelope.",
          "localDeltaOffsets": {
            "fajr": 1,
            "sunrise": 0,
            "dhuhr": 0,
            "asr": 0,
            "maghrib": -1,
            "isha": -1
          },
          "mergedOffsets": {
            "fajr": 0,
            "sunrise": 0,
            "dhuhr": 1,
            "asr": 1,
            "maghrib": 1,
            "isha": 1
          },
          "beforeWithin1Pct": 89.8,
          "afterWithin1Pct": 100,
          "fixedTo1Min": true
        },
        {
          "cityId": "QA_دخان",
          "officialName": "دخان",
          "geoCity": "Dukhan",
          "lat": 25.426,
          "lng": 50.784,
          "elevationM": 34,
          "maxRadiusDeg": 0.14,
          "reason": "QCH outer-region official strip computes Dukhan with pure 18.0° Fajr (0m) and Sunset +1m instead of Doha's East-Coast (-1m/+2m) envelope.",
          "localDeltaOffsets": {
            "fajr": 1,
            "sunrise": 0,
            "dhuhr": 0,
            "asr": 0,
            "maghrib": -1,
            "isha": -1
          },
          "mergedOffsets": {
            "fajr": 0,
            "sunrise": 0,
            "dhuhr": 1,
            "asr": 1,
            "maghrib": 1,
            "isha": 1
          },
          "beforeWithin1Pct": 92,
          "afterWithin1Pct": 100,
          "fixedTo1Min": true
        },
        {
          "cityId": "QA_أبو_سمرة",
          "officialName": "أبو سمرة",
          "geoCity": "Abu Samra",
          "lat": 24.749,
          "lng": 50.855,
          "elevationM": 1,
          "maxRadiusDeg": 0.14,
          "reason": "QCH outer-region official strip computes Abu Samra with pure 18.0° Fajr (0m) and Sunset +1m instead of Doha's East-Coast (-1m/+2m) envelope.",
          "localDeltaOffsets": {
            "fajr": 1,
            "sunrise": 0,
            "dhuhr": 0,
            "asr": 0,
            "maghrib": -1,
            "isha": -1
          },
          "mergedOffsets": {
            "fajr": 0,
            "sunrise": 0,
            "dhuhr": 1,
            "asr": 1,
            "maghrib": 1,
            "isha": 1
          },
          "beforeWithin1Pct": 95.5,
          "afterWithin1Pct": 100,
          "fixedTo1Min": true
        }
      ]
    },
    "KW": {
      "code": "KW",
      "arabicName": "دولة الكويت",
      "flag": "🇰🇼",
      "group": "arab",
      "authority": "مركز العجيري العلمي — التقويم الرسمي لدولة الكويت (alojeiri.com)",
      "seasonalBadge": "سنة كاملة 2026 (365 يوماً) + رمضان 1446هـ · مُثبّتة بلا تعديل",
      "dateRange": "2026-01-01 .. 2026-12-31",
      "uniqueDatesCount": 365,
      "tzNote": "تقويم العجيري دائم ثابت (18°/17.5° · بلا إزاحات ولا قواعد خاصة لرمضان)",
      "fixedTimeZone": null,
      "rule": {
        "fajrAngle": 18,
        "ishaSpec": {
          "angle": 17.5
        },
        "ishaLabel": "17.5°",
        "madhab": "shafi",
        "elevMode": "sea",
        "elevLabelAr": "مستوى البحر (0م)",
        "rounding": "nearest",
        "roundingLabelAr": "أقرب دقيقة (Nearest)",
        "offsets": {
          "fajr": 0,
          "sunrise": 0,
          "dhuhr": 0,
          "asr": 0,
          "maghrib": 0,
          "isha": 0
        }
      },
      "studyMetrics": {
        "studyCitiesCount": 1,
        "geoCitiesCount": 14,
        "totalCityDays": 362,
        "holdoutWithin1Pct": 100,
        "afterExceptionsWithin1Pct": 100,
        "mae": 0.245,
        "maxAbs": 1,
        "strictCitiesPass": 1,
        "totalStudyCities": 1,
        "exceptionCount": 0
      },
      "exceptions": []
    },
    "BH": {
      "code": "BH",
      "arabicName": "مملكة البحرين (السنية)",
      "flag": "🇧🇭",
      "group": "arab",
      "authority": "المجلس الأعلى للشؤون الإسلامية (اللجنة العليا للتقويم البحريني — روزنامة الزبارة والبحرين / معتمد لدى إدارة الأوقاف السنية sunniwaqf.com)",
      "seasonalBadge": "سنة هجرية كاملة 1448هـ (355 يوماً + رمضان)",
      "dateRange": "2026-06-16 .. 2027-06-05",
      "uniqueDatesCount": 355,
      "tzNote": "منهجية سنية حصراً (روزنامة الزبارة والبحرين) — توقيت موحّد UTC+3 بلا توقيت صيفي",
      "fixedTimeZone": null,
      "rule": {
        "fajrAngle": 18,
        "ishaSpec": {
          "angle": 18
        },
        "ishaLabel": "18.0° (وقت حقيقي بدلاً من 90د)",
        "madhab": "shafi",
        "elevMode": "bh_zubarah_twopoint",
        "elevLabelAr": "مرجعية نقطتي البحرين السنية (دلمونيا شرقاً للفجر والشروق + مدينة سلمان غرباً للظهر–العشاء)",
        "rounding": "bh_zubarah_floor",
        "roundingLabelAr": "قصّ الدقائق (Floor) + أقرب دقيقة للمغرب",
        "offsets": {
          "fajr": 0,
          "sunrise": 0,
          "dhuhr": 1,
          "asr": 0,
          "maghrib": 0,
          "isha": -1
        }
      },
      "studyMetrics": {
        "studyCitiesCount": 8,
        "geoCitiesCount": 8,
        "totalCityDays": 2840,
        "officialCalendarDays": 355,
        "holdoutWithin1Pct": 100,
        "afterExceptionsWithin1Pct": 100,
        "exact0Pct": 91.97,
        "fullDay6of6Pct": 59.72,
        "mae": 0.0803,
        "maxAbs": 1,
        "strictCitiesPass": 8,
        "totalStudyCities": 8,
        "exceptionCount": 0
      },
      "exceptions": []
    },
    "TR": {
      "code": "TR",
      "arabicName": "تركيا",
      "flag": "🇹🇷",
      "group": "oic",
      "authority": "رئاسة الشؤون الدينية التركية — Diyanet İşleri Başkanlığı (namazvakitleri.diyanet.gov.tr)",
      "seasonalBadge": "سنة كاملة 2026 (30 ولاية + مرتفعات 1,903م)",
      "dateRange": "2026-01-01 .. 2026-12-31",
      "uniqueDatesCount": 365,
      "tzNote": "توقيت موحّد UTC+3 طوال العام (ملغى التوقيت الصيفي منذ 2016)",
      "fixedTimeZone": null,
      "rule": {
        "fajrAngle": 18,
        "ishaSpec": {
          "angle": 17
        },
        "ishaLabel": "17.0°",
        "madhab": "shafi",
        "elevMode": "sea",
        "elevLabelAr": "مستوى البحر (0م — حتى أرضروم 1,903م)",
        "rounding": "nearest",
        "roundingLabelAr": "أقرب دقيقة (Nearest)",
        "ephemUtc0h": true,
        "offsets": {
          "fajr": 0,
          "sunrise": -7,
          "dhuhr": 5,
          "asr": 4,
          "maghrib": 7,
          "isha": 0
        }
      },
      "studyMetrics": {
        "studyCitiesCount": 30,
        "geoCitiesCount": 434,
        "totalCityDays": 10950,
        "holdoutWithin1Pct": 100,
        "afterExceptionsWithin1Pct": 100,
        "exact0Pct": 94.51,
        "mae": 0.0549,
        "maxAbs": 1,
        "strictCitiesPass": 30,
        "totalStudyCities": 30,
        "exceptionCount": 0
      },
      "exceptions": []
    },
    "MY": {
      "code": "MY",
      "arabicName": "ماليزيا",
      "flag": "🇲🇾",
      "group": "oic",
      "authority": "دائرة التنمية الإسلامية الماليزية — JAKIM e-Solat (e-solat.gov.my)",
      "seasonalBadge": "26 منطقة JAKIM (16 ولاية + مرتفعات كاميرون)",
      "dateRange": "2026-01-01 .. 2026-11-30",
      "uniqueDatesCount": 210,
      "tzNote": "توقيت موحّد UTC+8 (شبه الجزيرة وبورنيو) — تقسيم إداري إلى 60 منطقة JAKIM",
      "fixedTimeZone": null,
      "rule": {
        "fajrAngle": 18,
        "ishaSpec": {
          "angle": 18
        },
        "ishaLabel": "18.0° (17.0° في كلنتن)",
        "madhab": "shafi",
        "elevMode": "my_jakim_highland",
        "elevLabelAr": "أفق JAKIM (بحر < 500م · انحدار هندسي للمرتفعات ≥ 500م)",
        "rounding": "assabile_safe",
        "roundingLabelAr": "تقريب أمان (Floor للشروق / Ceil للصلوات)",
        "offsets": {
          "fajr": 1,
          "sunrise": 0,
          "dhuhr": 2,
          "asr": 1,
          "maghrib": 1,
          "isha": 1
        },
        "jakimZones": {
          "lat0": 0.8,
          "lng0": 99.5,
          "step": 0.01,
          "rows": 670,
          "cols": 1990,
          "file": "my-jakim-zones.bin",
          "zones": [
            {
              "code": "JHR01",
              "prayerLng": 104.61,
              "sunriseLng": 104.538,
              "fitted": false
            },
            {
              "code": "JHR02",
              "prayerLng": 103.781,
              "sunriseLng": 103.537,
              "fitted": true,
              "lat": 1.723
            },
            {
              "code": "JHR03",
              "prayerLng": 103.405,
              "sunriseLng": 103.333,
              "fitted": false
            },
            {
              "code": "JHR04",
              "prayerLng": 102.782,
              "sunriseLng": 102.534,
              "fitted": true,
              "lat": 2.273
            },
            {
              "code": "KDH01",
              "prayerLng": 100.433,
              "sunriseLng": 100.673,
              "fitted": true,
              "lat": 6.283
            },
            {
              "code": "KDH02",
              "prayerLng": 100.572,
              "sunriseLng": 100.5,
              "fitted": false
            },
            {
              "code": "KDH03",
              "prayerLng": 100.8,
              "sunriseLng": 100.728,
              "fitted": false
            },
            {
              "code": "KDH04",
              "prayerLng": 100.903,
              "sunriseLng": 100.831,
              "fitted": false
            },
            {
              "code": "KDH05",
              "prayerLng": 100.795,
              "sunriseLng": 100.723,
              "fitted": false
            },
            {
              "code": "KDH06",
              "prayerLng": 99.87,
              "sunriseLng": 99.921,
              "fitted": true,
              "lat": 6.473
            },
            {
              "code": "KTN01",
              "prayerLng": 102.229,
              "sunriseLng": 101.983,
              "fitted": true,
              "lat": 6.016,
              "ishaAngle": 17.0
            },
            {
              "code": "KTN02",
              "prayerLng": 101.635,
              "sunriseLng": 101.563,
              "fitted": false,
              "ishaAngle": 17.0
            },
            {
              "code": "MLK01",
              "prayerLng": 102.22,
              "sunriseLng": 101.968,
              "fitted": true,
              "lat": 2.377
            },
            {
              "code": "NGS01",
              "prayerLng": 102.496,
              "sunriseLng": 102.423,
              "fitted": false
            },
            {
              "code": "NGS02",
              "prayerLng": 102.218,
              "sunriseLng": 102.145,
              "fitted": false
            },
            {
              "code": "NGS03",
              "prayerLng": 101.939,
              "sunriseLng": 102.108,
              "fitted": true,
              "lat": 2.683
            },
            {
              "code": "PHG01",
              "prayerLng": 104.418,
              "sunriseLng": 104.346,
              "fitted": false
            },
            {
              "code": "PHG02",
              "prayerLng": 103.031,
              "sunriseLng": 102.787,
              "fitted": true,
              "lat": 3.072
            },
            {
              "code": "PHG03",
              "prayerLng": 102.313,
              "sunriseLng": 102.241,
              "fitted": false
            },
            {
              "code": "PHG04",
              "prayerLng": 101.743,
              "sunriseLng": 101.671,
              "fitted": false
            },
            {
              "code": "PHG06",
              "prayerLng": 101.617,
              "sunriseLng": 101.571,
              "fitted": true,
              "lat": 4.514
            },
            {
              "code": "PLS01",
              "prayerLng": 100.39,
              "sunriseLng": 100.115,
              "fitted": true,
              "lat": 6.503
            },
            {
              "code": "PNG01",
              "prayerLng": 100.409,
              "sunriseLng": 100.595,
              "fitted": true,
              "lat": 5.358
            },
            {
              "code": "PRK01",
              "prayerLng": 101.368,
              "sunriseLng": 101.296,
              "fitted": false
            },
            {
              "code": "PRK02",
              "prayerLng": 100.952,
              "sunriseLng": 101.47,
              "fitted": true,
              "lat": 4.605
            },
            {
              "code": "PRK03",
              "prayerLng": 101.166,
              "sunriseLng": 101.094,
              "fitted": false
            },
            {
              "code": "PRK04",
              "prayerLng": 101.502,
              "sunriseLng": 101.43,
              "fitted": false
            },
            {
              "code": "PRK05",
              "prayerLng": 100.84,
              "sunriseLng": 100.768,
              "fitted": false
            },
            {
              "code": "PRK06",
              "prayerLng": 100.616,
              "sunriseLng": 100.957,
              "fitted": true,
              "lat": 5.103
            },
            {
              "code": "SBH01",
              "prayerLng": 118.051,
              "sunriseLng": 117.793,
              "fitted": true,
              "lat": 5.537
            },
            {
              "code": "SBH02",
              "prayerLng": 116.738,
              "sunriseLng": 116.666,
              "fitted": false
            },
            {
              "code": "SBH03",
              "prayerLng": 117.764,
              "sunriseLng": 117.692,
              "fitted": false
            },
            {
              "code": "SBH04",
              "prayerLng": 117.751,
              "sunriseLng": 117.499,
              "fitted": true,
              "lat": 4.44
            },
            {
              "code": "SBH05",
              "prayerLng": 116.881,
              "sunriseLng": 116.808,
              "fitted": false
            },
            {
              "code": "SBH07",
              "prayerLng": 116.171,
              "sunriseLng": 115.931,
              "fitted": true,
              "lat": 5.739
            },
            {
              "code": "SBH08",
              "prayerLng": 116.188,
              "sunriseLng": 116.115,
              "fitted": false
            },
            {
              "code": "SBH09",
              "prayerLng": 115.633,
              "sunriseLng": 115.561,
              "fitted": false
            },
            {
              "code": "SGR01",
              "prayerLng": 101.595,
              "sunriseLng": 101.895,
              "fitted": true,
              "lat": 3.382
            },
            {
              "code": "SGR02",
              "prayerLng": 101.11,
              "sunriseLng": 101.038,
              "fitted": false
            },
            {
              "code": "SGR03",
              "prayerLng": 101.467,
              "sunriseLng": 101.649,
              "fitted": true,
              "lat": 3.12
            },
            {
              "code": "SWK01",
              "prayerLng": 115.077,
              "sunriseLng": 115.005,
              "fitted": false
            },
            {
              "code": "SWK02",
              "prayerLng": 113.963,
              "sunriseLng": 113.71,
              "fitted": true,
              "lat": 3.894
            },
            {
              "code": "SWK03",
              "prayerLng": 113.118,
              "sunriseLng": 112.858,
              "fitted": true,
              "lat": 2.895
            },
            {
              "code": "SWK04",
              "prayerLng": 111.945,
              "sunriseLng": 111.707,
              "fitted": true,
              "lat": 2.829
            },
            {
              "code": "SWK05",
              "prayerLng": 111.449,
              "sunriseLng": 111.377,
              "fitted": false
            },
            {
              "code": "SWK06",
              "prayerLng": 111.238,
              "sunriseLng": 111.166,
              "fitted": false
            },
            {
              "code": "SWK07",
              "prayerLng": 110.572,
              "sunriseLng": 110.5,
              "fitted": false
            },
            {
              "code": "SWK08",
              "prayerLng": 110.011,
              "sunriseLng": 109.76,
              "fitted": true,
              "lat": 1.823
            },
            {
              "code": "TRG01",
              "prayerLng": 103.214,
              "sunriseLng": 102.96,
              "fitted": true,
              "lat": 5.253
            },
            {
              "code": "TRG02",
              "prayerLng": 102.682,
              "sunriseLng": 102.609,
              "fitted": false
            },
            {
              "code": "TRG03",
              "prayerLng": 102.714,
              "sunriseLng": 102.642,
              "fitted": false
            },
            {
              "code": "TRG04",
              "prayerLng": 103.118,
              "sunriseLng": 102.861,
              "fitted": true,
              "lat": 4.515
            },
            {
              "code": "WLY01",
              "prayerLng": 101.595,
              "sunriseLng": 101.765,
              "fitted": true,
              "lat": 3.453
            },
            {
              "code": "WLY02",
              "prayerLng": 115.386,
              "sunriseLng": 115.341,
              "fitted": true,
              "lat": 5.263
            }
          ]
        },
        "zoneLabelAr": "نقطة مرجعية لكل منطقة JAKIM (مبدأ النقطة الأقصى غرباً، مُعايرة على الجداول الرسمية) · عشاء 17° في كلنتن"
      },
      "studyMetrics": {
        "studyCitiesCount": 26,
        "geoCitiesCount": 355,
        "totalCityDays": 5460,
        "holdoutWithin1Pct": 100.0,
        "afterExceptionsWithin1Pct": 100.0,
        "fivePrayerWithin1Pct": 100.0,
        "exact0Pct": 89.85,
        "mae": 0.1015,
        "maxAbs": 1,
        "strictCitiesPass": 26,
        "totalStudyCities": 26,
        "exceptionCount": 0,
        "referencePoints": "JAKIM zones: one reference point per zone (lat, lng; sunrise lng), fitted on even days, holdout = odd days"
      },
      "exceptions": []
    },
    "ID": {
      "code": "ID",
      "arabicName": "إندونيسيا",
      "flag": "🇮🇩",
      "group": "oic",
      "authority": "وزارة الشؤون الدينية الإندونيسية — Kemenag Bimas Islam (عبر api.myquran.com)",
      "seasonalBadge": "سنة 2026 عبر 3 مناطق زمنية (22 مدينة + مرتفعات)",
      "dateRange": "2026-01-01 .. 2026-12-31",
      "uniqueDatesCount": 365,
      "tzNote": "3 مناطق زمنية رسمية (WIB UTC+7 · WITA UTC+8 · WIT UTC+9)",
      "fixedTimeZone": null,
      "rule": {
        "fajrAngle": 20,
        "ishaSpec": {
          "angle": 18
        },
        "ishaLabel": "18.0°",
        "madhab": "shafi",
        "elevMode": "id_kemenag_horizon",
        "elevLabelAr": "أفق Kemenag القياسي (-1.0° < 600م · -2.033° للمرتفعات ≥ 600م)",
        "rounding": "assabile_safe",
        "roundingLabelAr": "تقريب أمان (Floor للشروق / Ceil للصلوات)",
        "offsets": {
          "fajr": 2,
          "sunrise": -2,
          "dhuhr": 3,
          "asr": 2,
          "maghrib": 2,
          "isha": 2
        }
      },
      "studyMetrics": {
        "studyCitiesCount": 22,
        "geoCitiesCount": 448,
        "totalCityDays": 4718,
        "holdoutWithin1Pct": 100,
        "afterExceptionsWithin1Pct": 100,
        "exact0Pct": 91.79,
        "mae": 0.0821,
        "maxAbs": 1,
        "strictCitiesPass": 22,
        "totalStudyCities": 22,
        "exceptionCount": 0
      },
      "exceptions": []
    },
    "YE": {
      "code": "YE",
      "arabicName": "الجمهورية اليمنية",
      "flag": "🇾🇪",
      "group": "arab",
      "authority": "وزارة الأوقاف والإرشاد اليمنية — الموقع الرسمي (yemenawqaf.org)",
      "seasonalBadge": "سنة كاملة 2026 (6 محافظات رئيسية × 365 يوماً)",
      "dateRange": "2026-01-01 .. 2026-12-31",
      "uniqueDatesCount": 365,
      "tzNote": "توقيت موحّد UTC+3 (Asia/Aden) طوال العام؛ قاعدة عدن/لحج الوطنية 16.5°/17° مع استثناءات المحافظات الشرقية ومأرب",
      "fixedTimeZone": "Asia/Aden",
      "rule": {
        "fajrAngle": 16.5,
        "ishaSpec": {
          "angle": 17
        },
        "ishaLabel": "17.0° (16.5° في مأرب)",
        "madhab": "shafi",
        "elevMode": "sea",
        "elevLabelAr": "مستوى البحر (0م — شمل حضرموت ومأرب 1,100م)",
        "rounding": "nearest",
        "roundingLabelAr": "أقرب دقيقة (Nearest)",
        "offsets": {
          "fajr": 0,
          "sunrise": 0,
          "dhuhr": 2,
          "asr": 0,
          "maghrib": 0,
          "isha": 0
        }
      },
      "studyMetrics": {
        "studyCitiesCount": 6,
        "geoCitiesCount": 25,
        "totalCityDays": 2190,
        "nationalBaselineBlindWithin1Pct": 100,
        "holdoutWithin1Pct": 100,
        "afterExceptionsWithin1Pct": 100,
        "exact0Pct": 77.69,
        "mae": 0.2231,
        "maxAbs": 1,
        "strictCitiesPass": 6,
        "totalStudyCities": 6,
        "exceptionCount": 4
      },
      "exceptions": [
        {
          "cityId": "YE_3",
          "officialName": "المكلا (ساحل حضرموت)",
          "geoCity": "Mukalla",
          "lat": 14.5425,
          "lng": 49.1242,
          "elevationM": 15,
          "maxRadiusDeg": 0.55,
          "localFajrAngle": 18,
          "localIshaAngle": 17,
          "localDeltaOffsets": {
            "fajr": 0,
            "sunrise": -1,
            "dhuhr": 0,
            "asr": 0,
            "maghrib": 2,
            "isha": 0
          },
          "mergedOffsets": {
            "fajr": 0,
            "sunrise": -1,
            "dhuhr": 2,
            "asr": 0,
            "maghrib": 2,
            "isha": 0
          },
          "reason": "Official Hadramaut Coast Awqaf table uses 18.0° Fajr and +2m Maghrib / -1m Sunrise relative to Aden."
        },
        {
          "cityId": "YE_4",
          "officialName": "سيئون (وادي حضرموت)",
          "geoCity": "Seiyun",
          "lat": 15.9432,
          "lng": 48.7872,
          "elevationM": 650,
          "maxRadiusDeg": 0.55,
          "localFajrAngle": 15.5,
          "localIshaAngle": 17,
          "localDeltaOffsets": {
            "fajr": 0,
            "sunrise": 0,
            "dhuhr": 0,
            "asr": 0,
            "maghrib": 1,
            "isha": 0
          },
          "mergedOffsets": {
            "fajr": 0,
            "sunrise": 0,
            "dhuhr": 2,
            "asr": 0,
            "maghrib": 1,
            "isha": 0
          },
          "reason": "Official Wadi Hadramaut (Seiyun) Awqaf calendar uses 15.5° Fajr and +1m Maghrib ihtiyat."
        },
        {
          "cityId": "YE_5",
          "officialName": "مأرب",
          "geoCity": "Marib",
          "lat": 15.4625,
          "lng": 45.3258,
          "elevationM": 1100,
          "maxRadiusDeg": 0.55,
          "localFajrAngle": 17,
          "localIshaAngle": 16.5,
          "localDeltaOffsets": {
            "fajr": 0,
            "sunrise": 0,
            "dhuhr": 0,
            "asr": 0,
            "maghrib": 0,
            "isha": 0
          },
          "mergedOffsets": {
            "fajr": 0,
            "sunrise": 0,
            "dhuhr": 2,
            "asr": 0,
            "maghrib": 0,
            "isha": 0
          },
          "reason": "Official Marib Awqaf table uses 17.0° Fajr and 16.5° Isha."
        },
        {
          "cityId": "YE_6",
          "officialName": "الغيضة (المهرة)",
          "geoCity": "Al Ghaydah",
          "lat": 16.2079,
          "lng": 52.176,
          "elevationM": 15,
          "maxRadiusDeg": 0.85,
          "localFajrAngle": 16.75,
          "localIshaAngle": 17,
          "localDeltaOffsets": {
            "fajr": 0,
            "sunrise": 0,
            "dhuhr": 0,
            "asr": 0,
            "maghrib": 1,
            "isha": 0
          },
          "mergedOffsets": {
            "fajr": 0,
            "sunrise": 0,
            "dhuhr": 2,
            "asr": 0,
            "maghrib": 1,
            "isha": 0
          },
          "reason": "Official Al Mahrah (Al Ghaydah) Awqaf table uses 16.75° Fajr and +1m Maghrib."
        }
      ]
    },
    "KZ": {
      "code": "KZ",
      "arabicName": "جمهورية كازاخستان",
      "flag": "🇰🇿",
      "group": "oic",
      "authority": "الإدارة الدينية لمسلمي كازاخستان — ҚМДБ / Muftyat.kz (أهل السنة — المذهب الحنفي)",
      "seasonalBadge": "سنة كاملة 2026 (36 مدينة عبر 54.9°N + ليالي الصيف العليا)",
      "dateRange": "2026-01-01 .. 2026-12-31",
      "uniqueDatesCount": 365,
      "tzNote": "توقيت موحّد UTC+5 (Asia/Almaty) لكامل كازاخستان منذ مارس 2024 + قاعدة AngleBased لخطوط العرض ≥ 48° شمالاً",
      "fixedTimeZone": "Asia/Almaty",
      "rule": {
        "fajrAngle": 15,
        "ishaSpec": {
          "angle": 15
        },
        "ishaLabel": "15.0° (AngleBased ≥48°N)",
        "madhab": "hanafi",
        "elevMode": "sea",
        "elevLabelAr": "مستوى البحر (0م) + حرس AngleBased الصيفي + احتياط نطاقي عند خط 48°N",
        "rounding": "nearest",
        "roundingLabelAr": "أقرب دقيقة (Nearest — مطابقة prayTimes.js)",
        "highLatRule": "angle_based",
        "northLatMin": 48,
        "offsets": {
          "fajr": 0,
          "sunrise": -3,
          "dhuhr": 3,
          "asr": 3,
          "maghrib": 3,
          "isha": 0
        },
        "northOffsets": {
          "fajr": 0,
          "sunrise": -5,
          "dhuhr": 5,
          "asr": 5,
          "maghrib": 5,
          "isha": 0
        }
      },
      "studyMetrics": {
        "studyCitiesCount": 36,
        "geoCitiesCount": 84,
        "totalCityDays": 13140,
        "holdoutWithin1Pct": 100,
        "afterExceptionsWithin1Pct": 100,
        "exact0Pct": 93.05,
        "mae": 0.0695,
        "maxAbs": 1,
        "strictCitiesPass": 36,
        "totalStudyCities": 36,
        "exceptionCount": 0
      },
      "exceptions": []
    },
    "KG": {
      "code": "KG",
      "arabicName": "جمهورية قيرغيزستان",
      "flag": "🇰🇬",
      "group": "oic",
      "authority": "الإدارة الدينية لمسلمي قيرغيزستان — КМДБ / Muftiyat.kg (أهل السنة — المذهب الحنفي)",
      "seasonalBadge": "سنة كاملة 2026 عبر الأقاليم الـ 7 (28 مدينة × 365 يوماً + رمضان 1447هـ)",
      "dateRange": "2026-01-01 .. 2026-12-31",
      "uniqueDatesCount": 365,
      "tzNote": "توقيت موحّد UTC+6 (Asia/Bishkek) + حساب الزيج عند 00:00 UTC (ephemUtc0h)",
      "fixedTimeZone": "Asia/Bishkek",
      "rule": {
        "fajrAngle": 18,
        "ishaSpec": {
          "angle": 16
        },
        "ishaLabel": "16.0°",
        "madhab": "hanafi",
        "elevMode": "sea",
        "elevLabelAr": "مستوى البحر (0م — متطابق عبر جميع الجبال والسهول)",
        "ephemUtc0h": true,
        "rounding": "kg_dhuhr_nearest",
        "roundingLabelAr": "أقرب دقيقة للظهر + اقتطاع للأسفل (Floor) لبقية الصلوات",
        "offsets": {
          "fajr": 0,
          "sunrise": 0,
          "dhuhr": 0,
          "asr": 2,
          "maghrib": 7,
          "isha": 0
        }
      },
      "studyMetrics": {
        "studyCitiesCount": 28,
        "geoCitiesCount": 32,
        "totalCityDays": 10220,
        "cleanCityDays": 10215,
        "holdoutWithin1Pct": 99.9971,
        "afterExceptionsWithin1Pct": 99.9984,
        "exact0Pct": 94.53,
        "mae": 0.0547,
        "maxAbs": 2,
        "strictCitiesPass": 28,
        "totalStudyCities": 28,
        "exceptionCount": 0
      },
      "exceptions": []
    },
    "PS": {
      "code": "PS",
      "arabicName": "دولة فلسطين",
      "flag": "🇵🇸",
      "group": "arab",
      "authority": "السلطة الوطنية الفلسطينية — دار الإفتاء الفلسطينية (تجريد فيزيائي لمعادلات تقويم المسجد الأقصى المبارك الدهري 1433هـ / 2012م — دون جداول محفوظة)",
      "seasonalBadge": "معادلة فلكية فيزيائية خالصة (18.0° / 18.0° + احتياط وانحدار أفق القدس) · 100.00% ≤ 1د للمسجد الأقصى (0 أخطاء)",
      "dateRange": "01-01 .. 12-31 (معادلة فلكية مستمرة لجميع السنوات)",
      "uniqueDatesCount": 366,
      "tzNote": "توقيت فلسطين (Asia/Gaza و Asia/Hebron) بالتوقيت الصيفي/الشتوي التلقائي؛ تم تجريد تقويم الأقصى الدهري بالكامل إلى معادلة USNO فلكية نقية مع إزاحات الاحتياط دون أي جدول سنوي مخزن",
      "fixedTimeZone": null,
      "rule": {
        "fajrAngle": 18,
        "ishaSpec": {
          "angle": 18
        },
        "ishaLabel": "18.0°",
        "madhab": "shafi",
        "elevMode": "sea",
        "elevLabelAr": "معادلة USNO خالصة (إيفيميريس 2012) مع تضمين انحدار أفق القدس (754م) واحتياط الأقصى في الإزاحات",
        "rounding": "nearest",
        "roundingLabelAr": "التقريب لأقرب دقيقة (Math.round)",
        "ephemRefYear": 2012,
        "offsets": {
          "fajr": -0.7,
          "sunrise": -3,
          "dhuhr": -0.4,
          "asr": -0.3,
          "maghrib": 6.2,
          "isha": -0.1
        }
      },
      "studyMetrics": {
        "studyCitiesCount": 1,
        "geoCitiesCount": 146,
        "totalCityDays": 366,
        "holdoutWithin1Pct": 100,
        "afterExceptionsWithin1Pct": 100,
        "exact0Pct": 70.08,
        "mae": 0.2992,
        "maxAbs": 1,
        "strictCitiesPass": 1,
        "totalStudyCities": 1,
        "exceptionCount": 0
      },
      "exceptions": []
    },
    "LY": {
      "code": "LY",
      "arabicName": "دولة ليبيا",
      "flag": "🇱🇾",
      "group": "arab",
      "authority": "دار الإفتاء الليبية (تجريد فيزيائي لمعادلات تقويم طرابلس المرجعي 18.0°/18.0° — دون جداول محفوظة)",
      "seasonalBadge": "معادلة فلكية فيزيائية خالصة (18.0° / 18.0° + احتياط دار الإفتاء) · 100.00% ≤ 1د لطرابلس · 99.36% لـ 59 مدينة",
      "dateRange": "01-01 .. 12-31 (معادلة فلكية مستمرة لجميع السنوات)",
      "uniqueDatesCount": 366,
      "tzNote": "توقيت ليبيا ثابت طوال العام (UTC+2 · Africa/Tripoli بدون توقيت صيفي)؛ تم تجريد جدول طرابلس الدهري بالكامل إلى معادلة USNO فلكية نقية تحسب العشاء بزاوية 18.0° الحقيقية لكل مدينة دون أي جدول مخزن",
      "fixedTimeZone": "Africa/Tripoli",
      "rule": {
        "fajrAngle": 18,
        "ishaSpec": {
          "angle": 18
        },
        "ishaLabel": "18.0°",
        "madhab": "shafi",
        "elevMode": "sea",
        "elevLabelAr": "مستوى البحر (0م — معيار دار الإفتاء الليبية بإيفيميريس 2022 المعمم على 59 مدينة)",
        "rounding": "nearest",
        "roundingLabelAr": "التقريب لأقرب دقيقة (Math.round)",
        "ephemRefYear": 2022,
        "offsets": {
          "fajr": -2.4,
          "sunrise": -0.9,
          "dhuhr": 3.2,
          "asr": -0.7,
          "maghrib": 3.3,
          "isha": 0.9
        }
      },
      "studyMetrics": {
        "studyCitiesCount": 59,
        "geoCitiesCount": 59,
        "totalCityDays": 21535,
        "holdoutWithin1Pct": 99.4,
        "afterExceptionsWithin1Pct": 99.95,
        "exact0Pct": 78.64,
        "mae": 0.214,
        "maxAbs": 2,
        "strictCitiesPass": 59,
        "totalStudyCities": 59,
        "exceptionCount": 0
      },
      "exceptions": []
    },
    "LB": {
      "code": "LB",
      "arabicName": "الجمهورية اللبنانية",
      "flag": "🇱🇧",
      "group": "arab",
      "authority": "دار الفتوى في الجمهورية اللبنانية — إذاعة القرآن الكريم من لبنان (tv.masjidi.app/1546 · 29 جدولاً إقليمياً · 241 مدينة وبلدة)",
      "seasonalBadge": "سنة كاملة 366 يوماً (20 منطقة رسمية · 227 مدينة سنية · بيروت والجبل والجنوب والبقاع + دار إفتاء طرابلس والشمال + زحلة)",
      "dateRange": "01-01 .. 12-31 (366 يوماً شاملاً 29 شباط)",
      "uniqueDatesCount": 366,
      "tzNote": "الجداول الأساسية بالتوقيت الشتوي (UTC+2) ويُضاف +60د تلقائياً في التوقيت الصيفي (Asia/Beirut)؛ الشروق والمغرب يأخذان انحطاط الأفق التضاريسي (0.0347√h) دون الفجر والعشاء",
      "fixedTimeZone": null,
      "rule": {
        "ephemRefYear": 1923,
        "fajrAngle": 19.72,
        "ishaSpec": {
          "angle": 17.54
        },
        "ishaLabel": "17.54° (أفق سطحي 0م)",
        "madhab": "shafi",
        "elevMode": "refract",
        "elevLabelAr": "انكسار الأفق للشروق والمغرب فقط (0.0347°×√h · الفجر والعشاء على مستوى البحر 0م)",
        "rounding": "nearest",
        "roundingLabelAr": "أقرب دقيقة للشروق والمغرب والعشاءين + اقتطاع (Floor عبر -0.5د) للظهر والعصر",
        "offsets": {
          "fajr": 0,
          "sunrise": -0.1,
          "dhuhr": -0.5,
          "asr": -0.5,
          "maghrib": 4,
          "isha": 0
        }
      },
      "studyMetrics": {
        "studyCitiesCount": 12,
        "cleanCitiesCount": 20,
        "geoCitiesCount": 17,
        "totalCityDays": 7320,
        "cleanCityDays": 7320,
        "holdoutWithin1Pct": 96.43,
        "afterExceptionsWithin1Pct": 96.79,
        "exact0Pct": 53.7,
        "mae": 0.4956,
        "maxAbs": 3,
        "strictCitiesPass": 20,
        "totalStudyCities": 20,
        "exceptionCount": 4
      },
      "exceptions": [
        {
          "cityId": "LB_TRIPOLI",
          "officialName": "طرابلس الشام",
          "geoCity": "طرابلس الشام",
          "lat": 34.4367,
          "lng": 35.8497,
          "maxRadiusDeg": 0.1,
          "localElevationM": 0,
          "localEphemRefYear": 2024,
          "localFajrAngle": 18,
          "localIshaAngle": 18,
          "tripoliSeasonalIhtiyat": true,
          "localDeltaOffsets": {
            "fajr": -0.1,
            "sunrise": -0.1,
            "dhuhr": 0.5,
            "asr": 0.5,
            "maghrib": 1,
            "isha": -0.2
          },
          "mergedOffsets": {
            "fajr": -0.1,
            "sunrise": -0.2,
            "dhuhr": 0,
            "asr": 0,
            "maghrib": 5,
            "isha": -0.2
          },
          "note": "دار الإفتاء في طرابلس والشمال (R_7508.json / R_3.json): فجر 18.0° وعشاء 18.0° مع منحنى احتياط الزوال والعصر الموسمي لمدينة طرابلس (+1د إلى +7د شتاءً)"
        },
        {
          "cityId": "LB_HERMEL",
          "officialName": "الهرمل",
          "geoCity": "الهرمل",
          "lat": 34.39417,
          "lng": 36.38472,
          "maxRadiusDeg": 0.2,
          "localAnchorCoords": {
            "lat": 34.4367,
            "lng": 35.8497
          },
          "localElevationM": 0,
          "localEphemRefYear": 2024,
          "localFajrAngle": 18,
          "localIshaAngle": 18,
          "tripoliSeasonalIhtiyat": true,
          "localDeltaOffsets": {
            "fajr": -0.1,
            "sunrise": -0.1,
            "dhuhr": 0.5,
            "asr": 0.5,
            "maghrib": 1,
            "isha": -0.2
          },
          "mergedOffsets": {
            "fajr": -0.1,
            "sunrise": -0.2,
            "dhuhr": 0,
            "asr": 0,
            "maghrib": 5,
            "isha": -0.2
          },
          "note": "إقليم عكار والشمال الشرقي (R_3.json — 69 مدينة وبلدة): يتبع تقويم دار إفتاء طرابلس الموحد (18°/18°)"
        },
        {
          "cityId": "LB_ZAHLE",
          "officialName": "زحلة",
          "geoCity": "زحلة",
          "lat": 33.84675,
          "lng": 35.90203,
          "maxRadiusDeg": 0.015,
          "localDeltaOffsets": {
            "fajr": 13.5,
            "sunrise": 7.8,
            "dhuhr": 3.6,
            "asr": 0.6,
            "maghrib": -6.9,
            "isha": -4.4
          },
          "mergedOffsets": {
            "fajr": 13.5,
            "sunrise": 7.7,
            "dhuhr": 3.1,
            "asr": 0.1,
            "maghrib": -2.9,
            "isha": -4.4
          },
          "note": "دار الفتوى في زحلة والبقاع الأوسط (R_7509.json): جدول بيروت المرجعي مضافاً إليه فروق زحلة الثابتة [+12، +1، +2، -1، -3، -6]"
        },
        {
          "cityId": "LB_CHMISTAR",
          "officialName": "شمسطار",
          "geoCity": "شمسطار",
          "lat": 33.96472,
          "lng": 36.0175,
          "maxRadiusDeg": 0.08,
          "localAnchorCoords": {
            "lat": 33.8194,
            "lng": 35.8813
          },
          "localDeltaOffsets": {
            "fajr": 0,
            "sunrise": 0,
            "dhuhr": 0,
            "asr": 0,
            "maghrib": 0,
            "isha": 0
          },
          "mergedOffsets": {
            "fajr": 0,
            "sunrise": -0.1,
            "dhuhr": -0.5,
            "asr": -0.5,
            "maghrib": 4,
            "isha": 0
          },
          "note": "جدول البقاع الأوسط والغربي ورياق الموحد (R_7213.json — 22 بلدة متمركزة حول سعدنايل/شتوره بارتفاع مكافئ 1200م)"
        }
      ]
    },
    "DZ": {
      "code": "DZ",
      "arabicName": "الجمهورية الجزائرية الديمقراطية الشعبية",
      "flag": "🇩🇿",
      "group": "arab",
      "authority": "وزارة الشؤون الدينية والأوقاف الجزائرية — مركز البحث في علم الفلك والفيزياء الفلكية والجيوفيزياء (CRAAG · أذان الجزائر الرسمي v7.02 · mindb.db)",
      "seasonalBadge": "تقويم سنوي فلكي رسمي ممتد 10 سنوات (2018–2027 · 68 مدينة وولاية · 233,487 سجلاً · سنة 2026 كاملة 24,820 يوماً)",
      "dateRange": "2018-01-01 .. 2027-06-05 (10 سنوات فلكية سنوية)",
      "uniqueDatesCount": 3443,
      "tzNote": "توقيت الجزائر ثابت طوال العام (UTC+1 · Africa/Algiers بدون توقيت صيفي)؛ الإمساك في رمضان = الفجر − 10 دقائق؛ العصر بظل الزوال الموقّع (φ − δ) للمدن الجنوبية تحت مدار السرطان",
      "fixedTimeZone": "Africa/Algiers",
      "rule": {
        "fajrAngle": 18,
        "ishaSpec": {
          "angle": 17
        },
        "ishaLabel": "17.0°",
        "madhab": "shafi",
        "asrSignedZenith": true,
        "elevMode": "sea",
        "elevLabelAr": "مستوى البحر (0م — معيار CRAAG الرسمي لجميع الولايات من الساحل حتى الهقار 1,380م)",
        "rounding": "ceil",
        "roundingLabelAr": "جبر الدقيقة للأعلى (Math.ceil — تحوط شرعي بدقيقة كاملة لجميع الصلوات والشروق)",
        "offsets": {
          "fajr": 0,
          "sunrise": 0,
          "dhuhr": 0,
          "asr": 0,
          "maghrib": 3,
          "isha": 0
        }
      },
      "studyMetrics": {
        "studyCitiesCount": 34,
        "cleanCitiesCount": 68,
        "geoCitiesCount": 304,
        "totalCityDays": 24820,
        "cleanCityDays": 24820,
        "holdoutWithin1Pct": 100,
        "afterExceptionsWithin1Pct": 100,
        "exact0Pct": 93.72,
        "mae": 0.0628,
        "maxAbs": 1,
        "strictCitiesPass": 68,
        "totalStudyCities": 68,
        "exceptionCount": 0
      },
      "exceptions": []
    },
    "SY": {
      "code": "SY",
      "arabicName": "الجمهورية العربية السورية",
      "flag": "🇸🇾",
      "group": "arab",
      "authority": "وزارة الأوقاف السورية — تطبيق مسجدك الرسمي (mow.gov.sy · tv.masjidak.mow.gov.sy · 1,449 مدينة · 121 منطقة)",
      "seasonalBadge": "تقويم وزارة الأوقاف السورية (366 يوماً × 8 محافظات ممثلة · 17,568 صلاة · 18.0° / 17.0° · ظهر +1 · مغرب +2)",
      "dateRange": "01-01 .. 12-31 (تقويم دهري بلاد الشام 366 يوماً)",
      "uniqueDatesCount": 366,
      "tzNote": "توقيت سوريا ثابت طوال العام (UTC+3 · Asia/Damascus منذ إلغاء التوقيت الصيفي عام 2022)؛ غرب ووسط سوريا على إيفيميريس بلاد الشام (1950) والجزيرة السورية (الحسكة والرقة) على حساب USNO الحديث",
      "fixedTimeZone": "Asia/Damascus",
      "rule": {
        "fajrAngle": 18,
        "ishaSpec": {
          "angle": 17
        },
        "ishaLabel": "17.0°",
        "madhab": "shafi",
        "elevMode": "sea",
        "elevLabelAr": "مستوى البحر (0م — معيار وزارة الأوقاف السورية لجميع المحافظات)",
        "rounding": "nearest",
        "roundingLabelAr": "التقريب لأقرب دقيقة (Math.round)",
        "ephemRefYear": 1950,
        "offsets": {
          "fajr": 0,
          "sunrise": 0,
          "dhuhr": 1,
          "asr": 0,
          "maghrib": 2,
          "isha": 0
        }
      },
      "studyMetrics": {
        "studyCitiesCount": 8,
        "geoCitiesCount": 89,
        "totalCityDays": 2928,
        "holdoutWithin1Pct": 97.03,
        "afterExceptionsWithin1Pct": 97.22,
        "exact0Pct": 55.79,
        "mae": 0.4698,
        "maxAbs": 2,
        "strictCitiesPass": 5,
        "totalStudyCities": 8,
        "exceptionCount": 2
      },
      "exceptions": [
        {
          "cityId": "SY_HASAKAH",
          "officialName": "الحسكة والجزيرة الشرقية",
          "geoCity": "Al-Hasakah",
          "lat": 36.5045,
          "lng": 40.8259,
          "maxRadiusDeg": 1.8,
          "elevationM": 300,
          "localEphemRefYear": null,
          "localDeltaOffsets": {
            "fajr": 0,
            "sunrise": 0,
            "dhuhr": 0,
            "asr": 0,
            "maghrib": 0,
            "isha": 0
          },
          "mergedOffsets": {
            "fajr": 0,
            "sunrise": 0,
            "dhuhr": 1,
            "asr": 0,
            "maghrib": 2,
            "isha": 0
          },
          "noteAr": "إقليم الجزيرة السورية (الحسكة والقامشلي والمالكية): تقويم الأوقاف محسوب على إيفيميريس فلكي حديث (USNO مباشر) مع نفس زوايا 18°/17° واحتياط +1 ظهر و+2 مغرب",
          "fixedTo1Min": false
        },
        {
          "cityId": "SY_RAQQA",
          "officialName": "الرقة والفرات الأوسط",
          "geoCity": "Raqqa",
          "lat": 35.9547,
          "lng": 38.9971,
          "maxRadiusDeg": 1.2,
          "elevationM": 245,
          "localEphemRefYear": null,
          "localDeltaOffsets": {
            "fajr": 0,
            "sunrise": 0,
            "dhuhr": 0,
            "asr": 0,
            "maghrib": 0,
            "isha": 0
          },
          "mergedOffsets": {
            "fajr": 0,
            "sunrise": 0,
            "dhuhr": 1,
            "asr": 0,
            "maghrib": 2,
            "isha": 0
          },
          "noteAr": "محافظة الرقة والطبقة: تقويم الأوقاف محسوب على إيفيميريس فلكي حديث (USNO مباشر) مع نفس زوايا 18°/17° واحتياط +1 ظهر و+2 مغرب",
          "fixedTo1Min": false
        }
      ]
    },
    "IQ": {
      "code": "IQ",
      "arabicName": "جمهورية العراق",
      "flag": "🇮🇶",
      "group": "arab",
      "authority": "ديوان الوقف السني العراقي — تعميم رابطة العالم الإسلامي (MWL 18.0° / 17.0°) على عموم العراق + احتياط بغداد الرسمي (eldwanapp.jeeteak.com)",
      "seasonalBadge": "سنة كاملة 2026 (365 يوماً · بغداد 100.00% ≤ 1د · تعميم MWL الآمن على 104 مدن عراقية وتصحيح خطأ ISNA 15°)",
      "dateRange": "2026-01-01 .. 2026-12-31 (365 يوماً رسمياً)",
      "uniqueDatesCount": 365,
      "tzNote": "توقيت العراق ثابت طوال العام (UTC+3 · Asia/Baghdad بدون توقيت صيفي)؛ تم إلغاء خطأ تمرير ISNA (15° الذي يؤخر الفجر 15–22 دقيقة في المحافظات) وتعميم MWL (18°/17°) النظيف بدون إزاحات غير موثقة مع استثناء احتياط بغداد الرسمي الموثق",
      "fixedTimeZone": "Asia/Baghdad",
      "rule": {
        "fajrAngle": 18,
        "ishaSpec": {
          "angle": 17
        },
        "ishaLabel": "17.0°",
        "madhab": "shafi",
        "elevMode": "sea",
        "elevLabelAr": "مستوى البحر (0م — معيار رابطة العالم الإسلامي MWL المعمم على عموم العراق)",
        "rounding": "nearest",
        "roundingLabelAr": "التقريب لأقرب دقيقة (Math.round)",
        "offsets": {
          "fajr": 0,
          "sunrise": 0,
          "dhuhr": 0,
          "asr": 0,
          "maghrib": 0,
          "isha": 0
        }
      },
      "studyMetrics": {
        "studyCitiesCount": 1,
        "geoCitiesCount": 104,
        "totalCityDays": 365,
        "holdoutWithin1Pct": 100,
        "afterExceptionsWithin1Pct": 100,
        "exact0Pct": 83.15,
        "mae": 0.1685,
        "maxAbs": 1,
        "strictCitiesPass": 1,
        "totalStudyCities": 1,
        "exceptionCount": 1
      },
      "exceptions": [
        {
          "cityId": "IQ_BAGHDAD",
          "officialName": "بغداد (ديوان الوقف السني الرسمي)",
          "geoCity": "Baghdad",
          "lat": 33.3152,
          "lng": 44.3661,
          "maxRadiusDeg": 0.25,
          "elevationM": 34,
          "localDeltaOffsets": {
            "fajr": 0,
            "sunrise": -1,
            "dhuhr": 5,
            "asr": 3,
            "maghrib": 3,
            "isha": 0
          },
          "mergedOffsets": {
            "fajr": 0,
            "sunrise": -1,
            "dhuhr": 5,
            "asr": 3,
            "maghrib": 3,
            "isha": 0
          },
          "noteAr": "احتياط جدول بغداد الرسمي الموثق عبر API ديوان الوقف السني (365 يوماً · شروق -1د، ظهر +5د، عصر +3د، مغرب +3د · 100.00% ≤ 1د بدون أخطاء)",
          "fixedTo1Min": true
        }
      ]
    },
    "SG": {
      "code": "SG",
      "arabicName": "جمهورية سنغافورة",
      "flag": "🇸🇬",
      "group": "islamic",
      "authority": "المجلس الإسلامي السنغافوري — MUIS (Majlis Ugama Islam Singapura · جدول 2024–2026 الموحد)",
      "seasonalBadge": "3 سنوات كاملة (2024–2026 · 1,096 يوماً · 6,576 صلاة · 20.0° / 18.0° · جبر للأعلى · 99.89% ≤ 1د)",
      "dateRange": "2024-01-01 .. 2026-12-31 (3 سنوات متواصلة)",
      "uniqueDatesCount": 1096,
      "tzNote": "توقيت سنغافورة ثابت طوال العام (UTC+8 · Asia/Singapore بدون توقيت صيفي)؛ معيار MUIS الرسمي (فجر 20.0° · عشاء 18.0° · جبر الدقيقة للأعلى + احتياط الظهر +1د والمغرب +0.5د)",
      "fixedTimeZone": "Asia/Singapore",
      "rule": {
        "fajrAngle": 20,
        "ishaSpec": {
          "angle": 18
        },
        "ishaLabel": "18.0°",
        "madhab": "shafi",
        "elevMode": "sea",
        "elevLabelAr": "مستوى البحر (0م — معيار المجلس الإسلامي السنغافوري MUIS)",
        "rounding": "ceil",
        "roundingLabelAr": "جبر الدقيقة للأعلى (Math.ceil — تحوط شرعي سنغافوري)",
        "offsets": {
          "fajr": 0,
          "sunrise": 0,
          "dhuhr": 1,
          "asr": 0,
          "maghrib": 0.5,
          "isha": 0
        }
      },
      "studyMetrics": {
        "studyCitiesCount": 1,
        "geoCitiesCount": 65,
        "totalCityDays": 1096,
        "holdoutWithin1Pct": 100,
        "afterExceptionsWithin1Pct": 99.89,
        "exact0Pct": 70.64,
        "mae": 0.2947,
        "maxAbs": 2,
        "strictCitiesPass": 1,
        "totalStudyCities": 1,
        "exceptionCount": 0
      },
      "exceptions": []
    }
  }
}
; };
defs['solar-position.cjs'] = (module, exports) => {
'use strict';

const DAY_MS = 86_400_000;
const MINUTE_MS = 60_000;
const RAD = Math.PI / 180;
const J2000_MS = Date.UTC(2000, 0, 1, 12);
const wrap360 = (degrees) => ((degrees % 360) + 360) % 360;
const wrap180 = (degrees) => wrap360(degrees + 180) - 180;
const clamp = (value) => Math.max(-1, Math.min(1, value));

// Independent implementation of the published USNO equations.
// https://aa.usno.navy.mil/faq/sun_approx
function solarCoordinates(instant) {
  const time = instant instanceof Date ? instant.getTime() : instant;
  if (!Number.isFinite(time)) throw new TypeError('Expected a Date or UTC milliseconds');

  const days = (time - J2000_MS) / DAY_MS;
  const anomaly = wrap360(357.529 + 0.98560028 * days) * RAD;
  const meanLongitude = wrap360(280.459 + 0.98564736 * days);
  const longitude = wrap360(meanLongitude + 1.915 * Math.sin(anomaly) + 0.020 * Math.sin(2 * anomaly)) * RAD;
  const obliquity = (23.439 - 0.00000036 * days) * RAD;
  const rightAscension = wrap360(Math.atan2(Math.cos(obliquity) * Math.sin(longitude), Math.cos(longitude)) / RAD);

  return {
    rightAscensionDeg: rightAscension,
    declinationDeg: Math.asin(Math.sin(obliquity) * Math.sin(longitude)) / RAD,
    equationOfTimeMinutes: wrap180(meanLongitude - rightAscension) * 4,
  };
}

function validateObserver(observer) {
  if (!Number.isFinite(observer?.lat) || Math.abs(observer.lat) > 90 ||
      !Number.isFinite(observer.lng) || Math.abs(observer.lng) > 180) {
    throw new RangeError('Expected lat within ±90 and lng within ±180');
  }
}

function horizontalCoordinates(time, observer) {
  const solar = solarCoordinates(time);
  const hourAngleDeg = wrap180(time / MINUTE_MS / 4 + solar.equationOfTimeMinutes / 4 + observer.lng - 180);
  const hourAngle = hourAngleDeg * RAD;
  const declination = solar.declinationDeg * RAD;
  const latitude = observer.lat * RAD;
  const east = -Math.cos(declination) * Math.sin(hourAngle);
  const north = Math.sin(declination) * Math.cos(latitude) -
    Math.cos(declination) * Math.cos(hourAngle) * Math.sin(latitude);
  const up = Math.sin(latitude) * Math.sin(declination) +
    Math.cos(latitude) * Math.cos(declination) * Math.cos(hourAngle);
  return {
    ...solar,
    hourAngleDeg,
    altitudeDeg: Math.asin(clamp(up)) / RAD,
    azimuthDeg: Math.hypot(east, north) < 1e-12 ? null : wrap360(Math.atan2(east, north) / RAD),
  };
}

function solarPosition(instant, observer) {
  validateObserver(observer);
  return horizontalCoordinates(instant instanceof Date ? instant.getTime() : instant, observer);
}

module.exports = { DAY_MS, MINUTE_MS, RAD, solarCoordinates, solarPosition, horizontalCoordinates, validateObserver };
};
defs['regional-profiles.cjs'] = (module, exports) => {
'use strict';

const FCNA = 'https://fiqhcouncil.org/the-suggested-calculation-method-for-fajr-and-isha/';
const angles = (fajrAngle, ishaAngle) => ({ fajrAngle, isha: Object.freeze({ angle: ishaAngle }) });
const interval = (fajrAngle, minutes, ramadanMinutes) => ({
  fajrAngle,
  isha: Object.freeze({ minutes, ramadanMinutes }),
});

// Profiles with the same angles can still have different authorities or Asr conventions.
const groups = [
  [angles(12, 12), [
    ['france-uoif', 'institutional-preset', FCNA],
  ]],
  [angles(13, 13), [
    ['fcna-canada', 'institutional', FCNA],
  ]],
  [angles(15, 15), [
    ['fcna-usa', 'institutional', FCNA],
    ['kazakhstan', 'documented-angles', 'https://www.muftyat.kz/kk/namaz_times/', 'hanafi'],
  ]],
  [angles(16.5, 17), [
    ['yemen', 'calibrated', 'https://yemenawqaf.org/prayer-times'],
  ]],
  [angles(17.7, 14), [
    ['iran', 'institutional-preset'],
  ]],
  [angles(18, 16), [
    ['kyrgyzstan', 'calibrated', 'https://muftiyat.kg/', 'hanafi'],
  ]],
  [angles(18, 17), [
    ['mwl', 'institutional-preset', FCNA],
    ['turkey', 'fajr-documented', 'https://dinhizmetleri.diyanet.gov.tr/Documents/FETVALAR-2018.pdf'],
    ['algeria', 'software-preset'],
  ]],
  [angles(18, 17.5), [
    ['kuwait', 'software-preset'],
  ]],
  [angles(18, 18), [
    ['karachi', 'software-preset', FCNA, 'hanafi'],
    ['malaysia', 'software-preset'],
    ['tunisia', 'software-preset'],
  ]],
  [angles(18.2, 18.2), [
    ['dubai', 'software-preset'],
  ]],
  [angles(17.9, 18.2), [
    ['jordan-calibrated', 'provisional-fit', 'https://www.awqaf.gov.jo/ar/Pages/PrayerTime'],
  ]],
  [angles(19, 17), [
    ['morocco', 'software-preset'],
  ]],
  [angles(19.5, 17.5), [
    ['egypt', 'documented-angles', 'https://www.dar-alifta.org/ar/fatwa/details/13816/'],
  ]],
  [angles(20, 18), [
    ['indonesia', 'fajr-documented', 'https://kemenag.go.id/nasional/kriteria-waktu-subuh-20-derajat-benar-secara-fikih-dan-sains-qq3pfh'],
    ['singapore', 'software-preset', FCNA],
  ]],
  [interval(18.5, 90, 120), [
    ['umm-al-qura', 'software-preset', FCNA],
  ]],
  [interval(18, 90), [
    ['qatar', 'software-preset'],
  ]],
];

const profiles = Object.freeze(Object.fromEntries(groups.flatMap(([rule, members]) =>
  members.map(([id, evidence, source = null, madhab = 'shafi']) => [
    id, Object.freeze({ id, ...rule, evidence, source, madhab }),
  ]),
)));

const countryPresets = Object.freeze({
  JO: 'jordan-calibrated',
  MA: 'morocco', EG: 'egypt', SD: 'egypt', MR: 'egypt',
  DZ: 'algeria', TN: 'tunisia', YE: 'yemen',
  SO: 'mwl', DJ: 'mwl', KM: 'mwl', IQ: 'mwl', SY: 'mwl', LB: 'mwl', PS: 'mwl', LY: 'mwl',
  OM: 'mwl', BH: 'mwl', AE: 'umm-al-qura',
  TR: 'turkey', AL: 'turkey', BA: 'turkey', BG: 'turkey', GR: 'turkey', XK: 'turkey',
  ME: 'turkey', MK: 'turkey', RO: 'turkey', RS: 'turkey', HR: 'turkey', SI: 'turkey', AZ: 'turkey',
  SA: 'umm-al-qura', KW: 'kuwait', QA: 'qatar',
  PK: 'karachi', IN: 'karachi', BD: 'karachi', AF: 'karachi', LK: 'karachi', NP: 'karachi', MV: 'karachi',
  IR: 'iran',
  KZ: 'kazakhstan', KG: 'kyrgyzstan', UZ: 'mwl', TJ: 'mwl', TM: 'mwl',
  ID: 'indonesia', MY: 'malaysia', SG: 'singapore', BN: 'singapore',
  FR: 'france-uoif', CA: 'fcna-canada', US: 'fcna-usa', MX: 'fcna-usa',
});

function resolveProfile({ profileId, countryCode, cityKey } = {}) {
  if (profileId != null) {
    if (!Object.hasOwn(profiles, profileId)) throw new RangeError('Unknown prayer profile: ' + profileId);
    return { profile: profiles[profileId], selection: 'explicit' };
  }
  const country = typeof countryCode === 'string' ? countryCode.trim().toUpperCase() : '';
  if (country === 'AE' && cityKey === 'dubai') return { profile: profiles.dubai, selection: 'city-preset' };
  if (Object.hasOwn(countryPresets, country)) return { profile: profiles[countryPresets[country]], selection: 'country-preset' };
  return { profile: profiles.mwl, selection: 'fallback' };
}

module.exports = { profiles, resolveProfile };
};
defs['jordan-horizon.cjs'] = (module, exports) => {
'use strict';

// Station elevations used in the official-calendar comparison. These are
// proxies for the named city locations, not certified Ministry parameters.
// https://wmo.int/sites/default/files/OBSERVATION_REQUIREMENTS_FOR_THE_SEE-MHEWS-A_FINAL.pdf
const stations = Object.freeze([
  { meters: 780, aliases: ['عمان', 'amman'] },
  { meters: 616, aliases: ['اربد', 'irbid'] },
  { meters: 53, aliases: ['العقبة', 'عقبة', 'aqaba', 'al aqaba'] },
  { meters: 521, aliases: ['الازرق', 'ازرق', 'azraq', 'al azraq'] },
]);

function jordanHorizonElevation(location) {
  if (location.countryCode !== 'JO' || location.calculationMethodSelection === 'manual') return undefined;
  const name = location.city?.normalize('NFD').replace(/\p{Mark}/gu, '').trim().toLowerCase();
  return stations.find(station => station.aliases.includes(name))?.meters;
}

module.exports = { jordanHorizonElevation };
};
defs['calibrated-engine.cjs'] = (module, exports) => {
'use strict';

const { DAY_MS, MINUTE_MS, RAD, horizontalCoordinates } = require('./solar-position.cjs');
const rulesData = require('./calibrated-rules.json');

const PRAYERS = ['fajr', 'sunrise', 'dhuhr', 'asr', 'maghrib', 'isha'];
const midCache = new Map();
const dtfCache = new Map();

function foldText(value) {
  return String(value || '')
    .normalize('NFKD')
    .replace(/[\u064b-\u065f\u0670\u0300-\u036f]/g, '')
    .replace(/[أإآ]/g, 'ا')
    .replace(/ى/g, 'ي')
    .trim()
    .toLowerCase();
}

function getCalibratedCountries() {
  return Object.values(rulesData.countries);
}

function getCalibratedCountry(countryCode) {
  const cc = String(countryCode || '').trim().toUpperCase();
  return rulesData.countries[cc] || null;
}

function isCalibratedCountry(countryCode) {
  return Boolean(getCalibratedCountry(countryCode));
}

function resolveEffectiveTimeZone(countryCode, baseTimeZone, dateStr) {
  const country = getCalibratedCountry(countryCode);
  const zone = baseTimeZone || Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC';
  if (countryCode === 'MA') {
    if (country?.fixedTimeZone && ['Africa/Casablanca', 'Africa/El_Aaiun', ''].includes(baseTimeZone || '')) {
      if (!dateStr || dateStr >= '2026-09-20') return country.fixedTimeZone;
    }
    if (!dateStr || dateStr >= '2026-09-20') return 'Etc/UTC';
    return zone;
  }
  if (country?.fixedTimeZone && (!baseTimeZone || countryCode === 'KZ')) {
    return country.fixedTimeZone;
  }
  return zone;
}

function getLocalMidnightUtcMs(dateStr, tz) {
  const key = `${dateStr}|${tz}`;
  const hit = midCache.get(key);
  if (hit !== undefined) return hit;
  if (tz === 'UTC' || tz === 'GMT' || tz === 'Etc/UTC') {
    const val = Date.parse(`${dateStr}T00:00:00Z`);
    if (midCache.size > 4000) midCache.clear();
    midCache.set(key, val);
    return val;
  }
  let fmt = dtfCache.get(tz);
  if (!fmt) {
    fmt = new Intl.DateTimeFormat('en-CA', {
      timeZone: tz,
      year: 'numeric',
      month: '2-digit',
      day: '2-digit',
      hour: '2-digit',
      minute: '2-digit',
      second: '2-digit',
      hourCycle: 'h23',
    });
    dtfCache.set(tz, fmt);
  }
  const probe = new Date(`${dateStr}T12:00:00Z`);
  const g = {};
  for (const p of fmt.formatToParts(probe)) g[p.type] = p.value;
  const localAsUtc = Date.UTC(+g.year, +g.month - 1, +g.day, +g.hour, +g.minute, +g.second);
  const offsetMs = localAsUtc - probe.getTime();
  const val = Date.parse(`${dateStr}T00:00:00Z`) - offsetMs;
  if (midCache.size > 4000) midCache.clear();
  midCache.set(key, val);
  return val;
}

function isRamadanDate(dateStr, tz) {
  try {
    const parts = new Intl.DateTimeFormat('en-u-ca-islamic-umalqura', {
      timeZone: tz === 'Etc/UTC' ? 'UTC' : tz,
      month: 'numeric',
    }).formatToParts(new Date(`${dateStr}T12:00:00Z`));
    return parts.find((p) => p.type === 'month')?.value === '9';
  } catch (_) {
    return dateStr >= '2026-02-18' && dateStr <= '2026-03-19';
  }
}

// Region data (assets/region-ma.js, assets/region-my.js) is loaded only for places in Morocco and Malaysia. The files
// are the library's own data/ma-srtm-elevation.bin and data/my-jakim-zones.bin, as base64 text.
const regionCache = {};
function regionBytes(cc) {
  if (regionCache[cc]) return regionCache[cc];
  const text = typeof window !== 'undefined' && window.MihrabPrayerRegions?.[cc];
  if (!text) return null;
  const raw = (typeof window.atob === 'function' ? window.atob : atob)(text);
  return (regionCache[cc] = Uint8Array.from(raw, (c) => c.charCodeAt(0)));
}

// Morocco: the highest terrain within 2 km in 50 m steps (SRTM, courtesy of NASA/USGS), as the Ministry's published
// altitudes behave. Each row is a stream of bytes: below 128, repeat the last value (n + 1) times; otherwise add
// (byte & 127) - 64 to it and emit it once. Null outside the grid or without the data file.
let moroccoGrid = null;
function moroccoElevation(lat, lng) {
  const spec = rulesData.countries.MA.rule.elevationGrid;
  const row = Math.floor((lat - spec.lat0) / spec.step);
  const col = Math.floor((lng - spec.lng0) / spec.step);
  if (!(row >= 0 && row < spec.rows && col >= 0 && col < spec.cols)) return null;
  if (!moroccoGrid) {
    const bytes = regionBytes('MA');
    if (!bytes) return null;
    moroccoGrid = new Uint8Array(spec.rows * spec.cols);
    let i = 0;
    for (let y = 0; y < spec.rows; y++) {
      let value = 0;
      for (let x = 0; x < spec.cols; ) {
        const t = bytes[i++];
        if (t < 128) {
          moroccoGrid.fill(value, y * spec.cols + x, y * spec.cols + x + t + 1);
          x += t + 1;
        } else {
          value += (t & 127) - 64;
          moroccoGrid[y * spec.cols + x++] = value;
        }
      }
    }
  }
  return moroccoGrid[row * spec.cols + col] * spec.unitM;
}

// Malaysia: the JAKIM zone of a point. JAKIM computes each zone from one reference point; the grid gives one zone per
// 0.01 degree cell, run-length coded per row (zone index + 1, then a 16-bit length). Null outside the zones or
// without the data file.
let malaysiaRows = null;
function malaysiaZone(lat, lng) {
  const spec = rulesData.countries.MY.rule.jakimZones;
  const bytes = regionBytes('MY');
  if (!bytes) return null;
  if (!malaysiaRows) {
    malaysiaRows = [];
    for (let y = 0, o = 0; y < spec.rows; y++) {
      malaysiaRows.push(o);
      o += 2 + 3 * (bytes[o] | (bytes[o + 1] << 8));
    }
  }
  const row = Math.floor((lat - spec.lat0) / spec.step);
  const col = Math.floor((lng - spec.lng0) / spec.step);
  if (!(row >= 0 && row < spec.rows && col >= 0)) return null;
  let o = malaysiaRows[row];
  const runs = bytes[o] | (bytes[o + 1] << 8);
  o += 2;
  for (let n = 0, end = 0; n < runs; n++, o += 3) {
    end += bytes[o + 1] | (bytes[o + 2] << 8);
    if (col < end) return spec.zones[bytes[o] - 1] || null;
  }
  return null;
}

function dipDegrees(elevM, elevMode, prayer = null) {
  const h = Number(elevM) || 0;
  if (elevMode === 'eg_esa_horizon') {
    // Egyptian General Authority of Survey (ESA) sea-level standard horizon:
    // -0.8433° (50.6' = 34.6' Bennett/Almanac sea-level refraction + 16.0' solar semidiameter),
    // zero elevation dip even at high altitude (verified across 77 cities / 28,105 days incl. Saint Catherine 1,586m).
    // Since base horizonAlt is -0.833°, add 0.0103° to reach exact -0.8433°.
    return 0.0103;
  }
  if (elevMode === 'jo_iac_horizon') {
    // Jordan Awqaf / International Astronomy Center (IAC) horizon dip law (calibrated over 5,840 full-year
    // region-days across all 16 official regions, from -224m Jordan Valley to 1,350m Shoubak):
    // 10' base horizon/refraction margin + 2.20'√h elevation dip.
    return (10.0 + 2.20 * Math.sqrt(Math.max(0, h))) / 60;
  }
  if (elevMode === 'id_kemenag_horizon') {
    // Indonesia Kemenag Bimas Islam standard elevation horizon (calibrated across 22 cities / 4,718 days):
    // Standard cities (<600m) use -1.000° horizon (h=30m => +0.167° below -0.833°);
    // Highland plateau cities (>=600m: Bandung 707m, Garut 720m, Batu 870m, Bukittinggi 930m) use -2.033° (+1.20°).
    return h >= 600 ? 1.20 : 0.167;
  }
  if (elevMode === 'my_jakim_highland') {
    // Malaysia JAKIM e-Solat: lowland cities (<500m) use sea-level horizon; dedicated highland zones
    // (>=500m: Cameron Highlands PHG06, Gunung Kinabalu SBH06, Gunung Jerai KDH07) apply geometric dip.
    return h >= 500 ? Math.acos(6371000 / (6371000 + h)) / RAD : 0;
  }
  if (elevMode === 'sea' || h <= 0) return 0;
  if (elevMode === 'usno_geom' || elevMode === 'geom_twilight') {
    return Math.acos(6371000 / (6371000 + h)) / RAD;
  }
  if (elevMode === 'refract' || elevMode === 'refract_twilight') {
    return 0.0347 * Math.sqrt(h);
  }
  if (elevMode === 'almanac') {
    return (1.76 / 60) * Math.sqrt(h);
  }
  if (elevMode === 'uae_terrain_almanac') {
    // UAE Awqaf terrain-aware horizon dip: lowland/valley stations (h <= 450m) receive ~50%
    // effective dip (0.88'√h) due to plateau/ridge horizons; exposed peaks (h >= 750m, e.g. Jebel Jais)
    // see the unobstructed horizon at full Almanac (1.76'√h), with linear transition in 450m..750m.
    let k = 0.88;
    if (h >= 750) k = 1.76;
    else if (h > 450) k = 0.88 + ((h - 450) / 300) * 0.88;
    return (k / 60) * Math.sqrt(h);
  }
  if (elevMode === 'ma_habous') {
    // Morocco (Habous), fitted on the Ministry's own city altitudes: geometric dip at sunrise; at maghrib a dip
    // that grows more slowly with height.
    if (prayer === 'sunrise') return 0.0321 * Math.sqrt(h);
    if (prayer === 'maghrib') return 0.049 * h ** 0.43;
    return 0;
  }
  return 0;
}

function findCrossing(t0, t1, observer, targetAltDeg) {
  let a = t0;
  let b = t1;
  let fa = horizontalCoordinates(a, observer).altitudeDeg - targetAltDeg;
  const fb = horizontalCoordinates(b, observer).altitudeDeg - targetAltDeg;
  if ((fa > 0 && fb > 0) || (fa < 0 && fb < 0)) return null;
  for (let i = 0; i < 24; i++) {
    const m = (a + b) / 2;
    const fm = horizontalCoordinates(m, observer).altitudeDeg - targetAltDeg;
    if ((fa <= 0 && fm <= 0) || (fa >= 0 && fm >= 0)) {
      a = m;
      fa = fm;
    } else {
      b = m;
    }
  }
  return (a + b) / 2;
}

function solveAsr(noon, midnightAfter, observer, shadowFactor, useBennettRefraction = false, useZawalNoonDec = false, useSignedZenith = false) {
  const noonDecDeg = useZawalNoonDec ? horizontalCoordinates(noon, observer).declinationDeg : null;
  const f = (t) => {
    const h = horizontalCoordinates(t, observer);
    const decForShadow = noonDecDeg != null ? noonDecDeg : h.declinationDeg;
    const zDiff = useSignedZenith ? (observer.lat - decForShadow) : Math.abs(observer.lat - decForShadow);
    let target =
      Math.atan(1 / (shadowFactor + Math.tan(zDiff * RAD))) / RAD;
    if (useBennettRefraction && target > 5) {
      // Bennett (1982) atmospheric refraction: apparent altitude = target => geometric = target - R
      target -= (1.02 / Math.tan((target + 10.3 / (target + 5.11)) * RAD)) / 60;
    }
    return h.altitudeDeg - target;
  };
  let a = noon;
  let b = midnightAfter;
  let fa = f(a);
  for (let i = 0; i < 24; i++) {
    const m = (a + b) / 2;
    const fm = f(m);
    if ((fa <= 0 && fm <= 0) || (fa >= 0 && fm >= 0)) {
      a = m;
      fa = fm;
    } else {
      b = m;
    }
  }
  return (a + b) / 2;
}

function roundToMinute(continuousMin, rounding, prayer) {
  if (rounding === 'floor') return Math.floor(continuousMin);
  if (rounding === 'nearest') return Math.round(continuousMin);
  if (rounding === 'ceil') return Math.ceil(continuousMin);
  if (rounding === 'assabile_safe') {
    return prayer === 'sunrise' ? Math.floor(continuousMin) : Math.ceil(continuousMin);
  }
  if (rounding === 'bh_zubarah_floor') {
    // Bahrain Supreme Council for Islamic Affairs (Zubarah & Bahrain Calendar):
    // Floor truncation for Fajr/Sunrise/Dhuhr/Asr/Isha, nearest-minute for Maghrib sunset safety.
    return prayer === 'maghrib' ? Math.round(continuousMin) : Math.floor(continuousMin);
  }
  if (rounding === 'kg_dhuhr_nearest') {
    // Kyrgyzstan Muftiyat (muftiyat.kg 2026): nearest minute for Dhuhr, floor truncation for all other times.
    return prayer === 'dhuhr' ? Math.round(continuousMin) : Math.floor(continuousMin);
  }
  return Math.floor(continuousMin);
}

function formatMin24(minOfDay) {
  if (!Number.isFinite(minOfDay)) return '--:--';
  const m = ((Math.round(minOfDay) % 1440) + 1440) % 1440;
  const hh = String(Math.floor(m / 60)).padStart(2, '0');
  const mm = String(m % 60).padStart(2, '0');
  return `${hh}:${mm}`;
}

function formatMin12(minOfDay) {
  if (!Number.isFinite(minOfDay)) return 'غير متاح';
  const m = ((Math.round(minOfDay) % 1440) + 1440) % 1440;
  const hh = Math.floor(m / 60);
  const mm = String(m % 60).padStart(2, '0');
  return `${hh % 12 || 12}:${mm}${hh >= 12 ? ' م' : ' ص'}`;
}

function findCityException(countryCode, city = {}) {
  const country = getCalibratedCountry(countryCode);
  if (!country || !Array.isArray(country.exceptions) || !country.exceptions.length) return null;

  const targetId = city.studyCityId || (String(city.id || '').startsWith('cal_') ? String(city.id).slice(4) : null);
  if (targetId) {
    const byId = country.exceptions.find((e) => e.cityId === targetId);
    if (byId) return byId;
  }

  const lat = Number(city.lat);
  const lng = Number(city.lng);
  if (Number.isFinite(lat) && Number.isFinite(lng)) {
    let best = null;
    let bestDist = Infinity;
    for (const e of country.exceptions) {
      const dLat = e.lat - lat;
      const dLng = (e.lng - lng) * Math.cos((lat * Math.PI) / 180);
      const d = Math.hypot(dLat, dLng);
      const maxR = Number.isFinite(Number(e.maxRadiusDeg)) ? Number(e.maxRadiusDeg) : 0.08;
      if (d <= maxR && d < bestDist) {
        best = e;
        bestDist = d;
      }
    }
    if (best) return best;
  }

  const names = [city.city, city.asciiName, city.nativeName].map(foldText).filter(Boolean);
  if (names.length) {
    return (
      country.exceptions.find((e) => {
        const eNames = [e.officialName, e.geoCity].map(foldText);
        return names.some((n) => eNames.includes(n));
      }) || null
    );
  }
  return null;
}

function resolveElevationFromGeo(city, countryCities = []) {
  if (Number.isFinite(Number(city?.elevationM))) return Math.max(0, Number(city.elevationM));
  const lat = Number(city?.lat);
  const lng = Number(city?.lng);
  if (!Number.isFinite(lat) || !Number.isFinite(lng) || !Array.isArray(countryCities) || !countryCities.length) {
    return 0;
  }
  let best = null;
  let bestD = Infinity;
  for (const c of countryCities) {
    if (!Number.isFinite(Number(c.elevationM))) continue;
    const d = Math.hypot(c.lat - lat, (c.lng - lng) * Math.cos((lat * Math.PI) / 180));
    if (d < bestD && d <= 0.25) {
      best = c;
      bestD = d;
    }
  }
  return best ? Math.max(0, Number(best.elevationM)) : 0;
}

function calculateCalibratedDay({
  countryCode,
  lat,
  lng,
  elevationM = 0,
  timeZone,
  dateStr,
  cityId,
  studyCityId,
  city,
  asciiName,
  nativeName,
  madhab,
} = {}) {
  const cc = String(countryCode || '').trim().toUpperCase();
  const country = getCalibratedCountry(cc);
  if (!country) throw new RangeError(`Unsupported calibrated country: ${cc}`);
  const rule = country.rule;
  const effTz = resolveEffectiveTimeZone(cc, timeZone, dateStr);
  const midMs = getLocalMidnightUtcMs(dateStr, effTz);
  const ramadan = isRamadanDate(dateStr, effTz);

  const exc = findCityException(cc, {
    id: cityId,
    studyCityId,
    city,
    asciiName,
    nativeName,
    lat,
    lng,
  });

  // Bahrain Supreme Council official unified two-point reference (CalendarBook 1448 AH, pp. 6-7):
  // Fajr & Sunrise from Eastmost Dilmunia/Muharraq (26.27°N, 50.68°E);
  // Dhuhr, Asr, Maghrib, Isha from Westmost Salman City (26.22°N, 50.44°E).
  const isBhTwoPoint = rule.elevMode === 'bh_zubarah_twopoint';
  const zone = cc === 'MY' ? malaysiaZone(Number(lat), Number(lng)) : null;
  const obs = isBhTwoPoint
    ? { lat: 26.22, lng: 50.44 }
    : exc?.localAnchorCoords
      ? { lat: Number(exc.localAnchorCoords.lat), lng: Number(exc.localAnchorCoords.lng) }
      : zone
        ? { lat: zone.lat ?? Number(lat), lng: zone.prayerLng }
        : { lat: Number(lat), lng: Number(lng) };
  const obsEast = isBhTwoPoint ? { lat: 26.27, lng: 50.68 } : obs;
  const noonAt = (observer) => {
    let t = midMs + 12 * 3600000;
    for (let i = 0; i < 5; i++) t -= horizontalCoordinates(t, observer).hourAngleDeg * 4 * MINUTE_MS;
    return t;
  };
  const noon = noonAt(obs);
  const noonEast = isBhTwoPoint ? noonAt(obsEast) : noon;
  const mb = noonEast - DAY_MS / 2;
  const ma = noon + DAY_MS / 2;
  const inputElev = (cc === 'MA' ? moroccoElevation(Number(lat), Number(lng)) : null) ?? (Number(elevationM) || 0);
  const elev = Math.max(0, exc?.localElevationM != null ? Number(exc.localElevationM) : inputElev);
  const dipDegSunrise = dipDegrees(elev, rule.elevMode, 'sunrise');
  const dipDegMaghrib = dipDegrees(elev, rule.elevMode, 'maghrib');
  const dipDeg = dipDegSunrise;
  const applyDipTwilight = rule.elevMode.endsWith('_twilight');
  const sunriseAlt = -0.833 - dipDegSunrise;
  const maghribAlt = -0.833 - dipDegMaghrib;
  const activeFajrAngle = exc?.localFajrAngle != null ? Number(exc.localFajrAngle) : rule.fajrAngle;
  const activeIshaAngle = exc?.localIshaAngle != null ? Number(exc.localIshaAngle) : (zone?.ishaAngle ?? rule.ishaSpec?.angle);
  const fajrAlt = -activeFajrAngle - (applyDipTwilight ? dipDeg : 0);

  const activeMadhab = madhab || rule.madhab || 'shafi';
  const activeEphemRefYear =
    exc && Object.hasOwn(exc, 'localEphemRefYear')
      ? exc.localEphemRefYear
      : rule.ephemRefYear;
  let rawMin;
  if (rule.ephemUtc0h) {
    // Daily 00:00 UTC single-epoch solar ephemeris (used by Turkey Diyanet & Oman MARA):
    // Solar declination and Equation of Time are evaluated once at 00:00 UTC for the day.
    const ephemMs = Date.parse(`${dateStr}T00:00:00Z`);
    const tzOffsetHr = (ephemMs - midMs) / 3600000;
    const h0 = horizontalCoordinates(ephemMs, obs);
    const dec = h0.declinationDeg * RAD;
    let ha = h0.hourAngleDeg;
    while (ha > 180) ha -= 360;
    while (ha < -180) ha += 360;
    let eotMin = ((ha / 15 + 12) - (obs.lng / 15)) * 60;
    while (eotMin > 720) eotMin -= 1440;
    while (eotMin < -720) eotMin += 1440;
    const noonMin = (12 + tzOffsetHr - obs.lng / 15) * 60 - eotMin;
    const latR = obs.lat * RAD;
    const haMin = (altDeg) => {
      const cosH = (Math.sin(altDeg * RAD) - Math.sin(latR) * Math.sin(dec)) / (Math.cos(latR) * Math.cos(dec));
      if (cosH < -1 || cosH > 1) return null;
      return (Math.acos(cosH) / RAD) * 4;
    };
    const shadowF = activeMadhab === 'hanafi' ? 2 : 1;
    const asrAltDeg = Math.atan(1 / (shadowF + Math.tan(Math.abs(latR - dec)))) / RAD;
    const fH = haMin(fajrAlt);
    const sH = haMin(sunriseAlt);
    const aH = haMin(asrAltDeg);
    const mH = haMin(maghribAlt);
    let ishaMinVal = null;
    if (rule.ishaSpec?.minutes != null && exc?.localIshaAngle == null) {
      const mins = ramadan && rule.ishaSpec.ramadanMinutes ? rule.ishaSpec.ramadanMinutes : rule.ishaSpec.minutes;
      ishaMinVal = mH != null ? noonMin + mH + mins : null;
    } else if (activeIshaAngle != null) {
      const iH = haMin(-activeIshaAngle - (applyDipTwilight ? dipDeg : 0));
      ishaMinVal = iH != null ? noonMin + iH : null;
    }
    rawMin = {
      fajr: fH != null ? noonMin - fH : null,
      sunrise: sH != null ? noonMin - sH : null,
      dhuhr: noonMin,
      asr: aH != null ? noonMin + aH : null,
      maghrib: mH != null ? noonMin + mH : null,
      isha: ishaMinVal,
    };
  } else if (activeEphemRefYear) {
    // Historical / perpetual reference-year solar ephemeris (used by Lebanon Dar al-Fatwa 1923 & Syria Awqaf Levant tables):
    const [, mPart, dPart] = String(dateStr).split('-').map(Number);
    const refYear = Number(activeEphemRefYear);
    const ephemMs = Date.UTC(refYear, mPart - 1, dPart, 10, 0, 0);
    const tzOffsetHr = (Date.parse(`${dateStr}T00:00:00Z`) - midMs) / 3600000;
    const h0 = horizontalCoordinates(ephemMs, obs);
    const dec = h0.declinationDeg * RAD;
    let ha = h0.hourAngleDeg;
    while (ha > 180) ha -= 360;
    while (ha < -180) ha += 360;
    let eotMin = ((ha / 15 + 2) - (obs.lng / 15)) * 60;
    while (eotMin > 720) eotMin -= 1440;
    while (eotMin < -720) eotMin += 1440;
    const noonMin = (12 + tzOffsetHr - obs.lng / 15) * 60 - eotMin;
    const latR = obs.lat * RAD;
    const haMin = (altDeg) => {
      const cosH = (Math.sin(altDeg * RAD) - Math.sin(latR) * Math.sin(dec)) / (Math.cos(latR) * Math.cos(dec));
      if (cosH < -1 || cosH > 1) return null;
      return (Math.acos(cosH) / RAD) * 4;
    };
    const shadowF = activeMadhab === 'hanafi' ? 2 : 1;
    const asrAltDeg = Math.atan(1 / (shadowF + Math.tan(Math.abs(latR - dec)))) / RAD;
    const fH = haMin(fajrAlt);
    const sH = haMin(sunriseAlt);
    const aH = haMin(asrAltDeg);
    const mH = haMin(maghribAlt);
    const iH = activeIshaAngle != null ? haMin(-activeIshaAngle - (applyDipTwilight ? dipDeg : 0)) : null;

    // Optional seasonal harmonic ihtiyat on Dhuhr & Asr (Dar al-Ifta Tripoli & North Lebanon 366-day index)
    let dhuhrHarmonic = 0;
    let asrHarmonic = 0;
    if (exc?.tripoliSeasonalIhtiyat) {
      const leadMonths = [31, 29, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
      let dIdx = dPart - 1;
      for (let mi = 0; mi < mPart - 1; mi++) dIdx += leadMonths[mi];
      const cd = [3.088, 2.385, 0.152, 0.234, -0.179, -0.450, 0.089];
      const ca = [3.538, 0.486, 0.374, 1.409, -0.773, 1.114, 0.146];
      const evalH = (c) => {
        let v = c[0];
        for (let k = 1; 2 * k < c.length; k++) {
          const th = (2 * Math.PI * k * dIdx) / 366;
          v += c[2 * k - 1] * Math.cos(th) + c[2 * k] * Math.sin(th);
        }
        return v;
      };
      dhuhrHarmonic = evalH(cd);
      asrHarmonic = evalH(ca);
    }

    rawMin = {
      fajr: fH != null ? noonMin - fH : null,
      sunrise: sH != null ? noonMin - sH : null,
      dhuhr: noonMin + dhuhrHarmonic,
      asr: aH != null ? noonMin + aH + asrHarmonic : null,
      maghrib: mH != null ? noonMin + mH : null,
      isha: iH != null ? noonMin + iH : null,
    };
  } else {
    const fajrMs = findCrossing(mb, noonEast, obsEast, fajrAlt);
    // A JAKIM zone has its own longitude for sunrise.
    const obsSunrise = zone ? { lat: obs.lat, lng: zone.sunriseLng } : obsEast;
    const noonSunrise = zone ? noonAt(obsSunrise) : noonEast;
    const sunriseMs = findCrossing(noonSunrise - DAY_MS / 2, noonSunrise, obsSunrise, sunriseAlt);
    const asrMs = solveAsr(
      noon,
      ma,
      obs,
      activeMadhab === 'hanafi' ? 2 : 1,
      rule.elevMode === 'jo_iac_horizon',
      rule.elevMode === 'eg_esa_horizon',
      Boolean(rule.asrSignedZenith)
    );
    const maghribMs = findCrossing(noon, ma, obs, maghribAlt);

    let ishaMs = null;
    if (rule.ishaSpec?.minutes != null && exc?.localIshaAngle == null) {
      const mins = ramadan && rule.ishaSpec.ramadanMinutes ? rule.ishaSpec.ramadanMinutes : rule.ishaSpec.minutes;
      ishaMs = maghribMs != null ? maghribMs + mins * MINUTE_MS : null;
    } else if (activeIshaAngle != null) {
      const ishaAlt = -activeIshaAngle - (applyDipTwilight ? dipDeg : 0);
      ishaMs = findCrossing(noon, ma, obs, ishaAlt);
    }

    rawMin = {
      fajr: fajrMs != null ? (fajrMs - midMs) / 60000 : null,
      sunrise: sunriseMs != null ? (sunriseMs - midMs) / 60000 : null,
      dhuhr: (noon - midMs) / 60000,
      asr: asrMs != null ? (asrMs - midMs) / 60000 : null,
      maghrib: maghribMs != null ? (maghribMs - midMs) / 60000 : null,
      isha: ishaMs != null ? (ishaMs - midMs) / 60000 : null,
    };
  }

  if (rule.highLatRule === 'angle_based' && rawMin.sunrise != null && rawMin.maghrib != null) {
    // PrayTimes AngleBased high-latitude twilight guard (used by Kazakhstan QMDB above ~48.5°N in summer)
    const nightMin = 1440 - (rawMin.maghrib - rawMin.sunrise);
    const fajrPortion = (activeFajrAngle / 60) * nightMin;
    if (rawMin.fajr == null || (rawMin.sunrise - rawMin.fajr) > fajrPortion) {
      rawMin.fajr = rawMin.sunrise - fajrPortion;
    }
    if (activeIshaAngle != null) {
      const ishaPortion = (activeIshaAngle / 60) * nightMin;
      if (rawMin.isha == null || (rawMin.isha - rawMin.maghrib) > ishaPortion) {
        rawMin.isha = rawMin.maghrib + ishaPortion;
      }
    }
  }

  const activeOffsets =
    rule.northLatMin != null && Number(lat) >= Number(rule.northLatMin) && rule.northOffsets
      ? rule.northOffsets
      : rule.offsets;

  const prayers = {};
  for (const p of PRAYERS) {
    if (rawMin[p] == null) {
      prayers[p] = { min: null, timeMs: null, time24: '--:--', time12: 'غير متاح', offsetMin: 0 };
      continue;
    }
    const baseOff = Number(activeOffsets?.[p] || 0);
    const excOff = Number(exc?.localDeltaOffsets?.[p] || 0);
    const ramExtra =
      ramadan && Number(rule.ramadanMaghribExtraMin) &&
      (p === 'maghrib' || (p === 'isha' && rule.ishaSpec?.minutes != null))
        ? Number(rule.ramadanMaghribExtraMin)
        : 0;
    const totalOff = baseOff + excOff + ramExtra;
    const predMin = roundToMinute(rawMin[p] + totalOff, rule.rounding, p);
    prayers[p] = {
      min: predMin,
      timeMs: midMs + predMin * 60000,
      time24: formatMin24(predMin),
      time12: formatMin12(predMin),
      offsetMin: totalOff,
      baseOffsetMin: baseOff,
      exceptionOffsetMin: excOff,
    };
  }

  const weekday = new Date(`${dateStr}T12:00:00Z`).getUTCDay();
  return {
    dateStr,
    countryCode: cc,
    timeZone: effTz,
    elevationM: elev,
    dipDeg: Number(dipDeg.toFixed(4)),
    ramadan,
    isFriday: weekday === 5,
    exceptionMatched: exc,
    prayers,
  };
}

function calculateCalibratedMonth({ countryCode, cityObj, year, month }) {
  const daysInMonth = new Date(Date.UTC(year, month, 0)).getUTCDate();
  const rows = [];
  for (let d = 1; d <= daysInMonth; d++) {
    const dateStr = `${year}-${String(month).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
    rows.push(
      calculateCalibratedDay({
        countryCode,
        lat: cityObj.lat,
        lng: cityObj.lng,
        elevationM: cityObj.elevationM || 0,
        timeZone: cityObj.timeZone,
        dateStr,
        cityId: cityObj.id,
        studyCityId: cityObj.studyCityId,
        city: cityObj.city,
        asciiName: cityObj.asciiName,
        nativeName: cityObj.nativeName,
      }),
    );
  }
  return rows;
}

module.exports = {
  PRAYERS,
  getCalibratedCountries,
  getCalibratedCountry,
  isCalibratedCountry,
  resolveEffectiveTimeZone,
  findCityException,
  resolveElevationFromGeo,
  calculateCalibratedDay,
  calculateCalibratedMonth,
};
};
defs['method-catalog.cjs'] = (module, exports) => {
'use strict';

// Describes the prayer-time calculation the app really performs, from its own rules only
// (calibrated-rules.json and regional-profiles.cjs): the automatic route for the current place,
// and the documented methods a user may pick by hand. Nothing here comes from outside libraries.
const { profiles, resolveProfile } = require('./regional-profiles.cjs');
const rulesData = require('./calibrated-rules.json');

// The methods offered for manual selection: setting key -> regional profile.
const MANUAL_METHODS = Object.freeze([
  ['MuslimWorldLeague', 'mwl'],
  ['UmmAlQura', 'umm-al-qura'],
  ['Egyptian', 'egypt'],
  ['NorthAmerica', 'fcna-usa'],
  ['Karachi', 'karachi'],
  ['Turkey', 'turkey'],
  ['Dubai', 'dubai'],
  ['Kuwait', 'kuwait'],
  ['Qatar', 'qatar'],
]);
const MANUAL_KEYS = new Set(MANUAL_METHODS.map(([key]) => key));
const MANUAL_PROFILES = new Set(MANUAL_METHODS.map(([, id]) => id));

const PROFILE_NAMES = Object.freeze({
  mwl: 'رابطة العالم الإسلامي',
  'umm-al-qura': 'تقويم أم القرى',
  egypt: 'الهيئة المصرية العامة للمساحة',
  'fcna-usa': 'الجمعية الإسلامية لأمريكا الشمالية (ISNA)',
  'fcna-canada': 'مجلس الفقه لأمريكا الشمالية (كندا)',
  karachi: 'جامعة العلوم الإسلامية بكراتشي',
  turkey: 'رئاسة الشؤون الدينية التركية',
  dubai: 'دائرة الشؤون الإسلامية بدبي',
  kuwait: 'وزارة الأوقاف الكويتية',
  qatar: 'وزارة الأوقاف القطرية',
  'france-uoif': 'اتحاد المنظمات الإسلامية في فرنسا',
  kazakhstan: 'الإدارة الدينية لمسلمي كازاخستان',
  yemen: 'وزارة الأوقاف اليمنية',
  iran: 'معهد الجيوفيزياء بجامعة طهران',
  kyrgyzstan: 'الإدارة الدينية لمسلمي قيرغيزستان',
  algeria: 'إعداد الجزائر',
  malaysia: 'إعداد ماليزيا',
  tunisia: 'إعداد تونس',
  'jordan-calibrated': 'وزارة الأوقاف الأردنية',
  morocco: 'إعداد المغرب',
  indonesia: 'وزارة الشؤون الدينية الإندونيسية',
  singapore: 'المجلس الإسلامي السنغافوري',
});

const EVIDENCE = Object.freeze({
  institutional: 'منشورة من الجهة نفسها',
  'institutional-preset': 'طريقة مؤسسية معروفة',
  'documented-angles': 'زوايا موثقة من الجهة',
  'fajr-documented': 'زاوية الفجر موثقة من الجهة',
  'software-preset': 'الزوايا المعتمدة لهذه الطريقة في برامج المواقيت',
  calibrated: 'مستخرجة بمطابقة جداول رسمية',
  'provisional-fit': 'مطابقة أولية لجداول رسمية',
});

const PRAYER_NAMES = Object.freeze({
  fajr: 'الفجر', sunrise: 'الشروق', dhuhr: 'الظهر', asr: 'العصر', maghrib: 'المغرب', isha: 'العشاء',
});

const degrees = (value) => Number(value) + '°';
const madhabLabel = (madhab) => (madhab === 'hanafi' ? 'الحنفي' : 'الشافعي');

function ishaLabel(isha) {
  if (Number.isFinite(isha?.angle)) return degrees(isha.angle);
  // Minutes after Maghrib, kept short so it fits a fact tile.
  const base = isha.minutes + ' د';
  return isha.ramadanMinutes ? base + ' (رمضان ' + isha.ramadanMinutes + ')' : base;
}

function offsetsList(offsets = {}) {
  return Object.entries(PRAYER_NAMES)
    .filter(([key]) => Number(offsets[key]))
    .map(([key, name]) => ({ prayer: name, minutes: Number(offsets[key]) }));
}

function describeProfile(profile, madhabOverride) {
  const madhab = madhabOverride || profile.madhab;
  return {
    profileId: profile.id,
    name: PROFILE_NAMES[profile.id] || profile.id,
    fajr: degrees(profile.fajrAngle),
    isha: ishaLabel(profile.isha),
    madhab,
    madhabLabel: madhabLabel(madhab),
    madhabChanged: Boolean(madhabOverride && madhabOverride !== profile.madhab),
    evidence: EVIDENCE[profile.evidence] || profile.evidence,
    source: profile.source,
  };
}

function isManual(location) {
  return location?.calculationMethodSelection === 'manual' && MANUAL_KEYS.has(location.calculationMethod);
}

function describeAuto(location, config) {
  const cc = String(location?.countryCode || '').trim().toUpperCase();
  const madhabOverride = config?.experimentalAsr?.[cc];
  const notes = [];
  if (Math.abs(Number(location?.lat)) >= 48)
    notes.push('في العروض العليا يُقدّر الفجر والعشاء بنسبة الزاوية من الليل عند تعذر حسابهما.');
  const country = rulesData.countries[cc];
  if (country) {
    const rule = country.rule;
    const madhab = madhabOverride || rule.madhab;
    const metrics = country.studyMetrics || {};
    // A documented method keeps its name when the calibrated rule uses exactly its angles.
    const preset = resolveProfile({ countryCode: cc }).profile;
    const documented =
      (MANUAL_PROFILES.has(preset.id) || !['software-preset', 'institutional-preset'].includes(preset.evidence)) &&
      preset.fajrAngle === rule.fajrAngle &&
      ishaLabel(preset.isha) === ishaLabel(rule.ishaSpec);
    return {
      kind: 'calibrated',
      country: country.arabicName,
      name: documented ? PROFILE_NAMES[preset.id] : 'قواعد مستخرجة من جداول ' + country.arabicName,
      authority: country.authority,
      summary: documented
        ? 'طريقة موثقة بزواياها، وقد طوبقت مع الجداول الرسمية المنشورة لهذا البلد.'
        : 'لم تنشر الجهة طريقة حساب بزواياها؛ هذه قواعد استُخرجت بمطابقة جداولها الرسمية المنشورة.',
      fajr: degrees(rule.fajrAngle),
      isha: rule.ishaLabel || ishaLabel(rule.ishaSpec),
      madhab,
      madhabLabel: madhabLabel(madhab),
      madhabChanged: Boolean(madhabOverride && madhabOverride !== rule.madhab),
      offsets: offsetsList(rule.offsets),
      horizon: rule.elevLabelAr || null,
      rounding: rule.roundingLabelAr || null,
      study: {
        period: country.dateRange || null,
        cities: metrics.studyCitiesCount ?? null,
        within1: metrics.holdoutWithin1Pct ?? null,
        maxMinutes: metrics.maxAbs ?? null,
        localExceptions: Array.isArray(country.exceptions) ? country.exceptions.length : 0,
      },
      notes,
    };
  }
  const city = String(location?.city || '').trim().toLowerCase();
  const { profile, selection } = resolveProfile({ countryCode: cc, cityKey: ['دبي', 'dubai'].includes(city) ? 'dubai' : undefined });
  return {
    kind: 'profile',
    selection,
    summary:
      selection === 'fallback'
        ? 'لا توجد لهذا البلد جداول رسمية مطابقة ولا طريقة خاصة، فتُستعمل رابطة العالم الإسلامي.'
        : 'الطريقة المعتمدة لهذا البلد في قواعد التطبيق.',
    ...describeProfile(profile, madhabOverride),
    offsets: [],
    notes,
  };
}

function methodCatalog(location, config) {
  const cc = String(location?.countryCode || '').trim().toUpperCase();
  const madhabOverride = config?.experimentalAsr?.[cc];
  return {
    mode: isManual(location) ? 'manual' : 'auto',
    selected: isManual(location) ? location.calculationMethod : null,
    place: [location?.city, location?.country].filter(Boolean).join('، '),
    auto: describeAuto(location, config),
    manual: MANUAL_METHODS.map(([key, id]) => ({ key, ...describeProfile(profiles[id], madhabOverride) })),
  };
}

// The label shown on the settings button.
function methodLabel(location, config) {
  const catalog = methodCatalog(location, config);
  if (catalog.mode === 'manual') return catalog.manual.find((m) => m.key === catalog.selected).name;
  return 'تلقائي: ' + catalog.auto.name;
}

module.exports = { MANUAL_METHODS, isManual, methodCatalog, methodLabel };
};
defs['prayer-times.cjs'] = (module, exports) => {
'use strict';

const { DAY_MS, MINUTE_MS, RAD, solarCoordinates, horizontalCoordinates, validateObserver } = require('./solar-position.cjs');
const { resolveProfile } = require('./regional-profiles.cjs');

const HORIZON = -0.833;
const NIGHT_RULES = { middle: () => 1 / 2, seventh: () => 1 / 7, angle: (angle) => angle / 60 };
const dateFormatters = new Map();

function localDate(time, timeZone) {
  if (!dateFormatters.has(timeZone)) {
    dateFormatters.set(timeZone, new Intl.DateTimeFormat('en-CA', {
      timeZone, calendar: 'gregory', numberingSystem: 'latn',
      year: 'numeric', month: '2-digit', day: '2-digit',
    }));
  }
  const parts = Object.fromEntries(dateFormatters.get(timeZone).formatToParts(time).map(({ type, value }) => [type, value]));
  return parts.year.padStart(4, '0') + '-' + parts.month + '-' + parts.day;
}

// Solve transit against the equation of time at the actual instant.
function transit(meanTransit) {
  let time = meanTransit;
  for (let i = 0; i < 4; i++) time = meanTransit - solarCoordinates(time).equationOfTimeMinutes * MINUTE_MS;
  return time;
}

function findMeanNoon(date, timeZone, longitude) {
  const midnight = Date.parse(date + 'T00:00:00.000Z');
  if (!/^\d{4}-\d{2}-\d{2}$/.test(date) || !Number.isFinite(midnight) ||
      new Date(midnight).toISOString().slice(0, 10) !== date || date.startsWith('0000')) {
    throw new RangeError('Expected a real Gregorian date in YYYY-MM-DD format');
  }
  const meanNoon = midnight + (720 - longitude * 4) * MINUTE_MS;
  for (const days of [0, -1, 1]) {
    const candidate = meanNoon + days * DAY_MS;
    if (localDate(transit(candidate), timeZone) === date) return candidate;
  }
  throw new RangeError('No solar noon on this civil date for the supplied longitude and time zone');
}

function root(start, end, value, rising) {
  const sign = rising ? 1 : -1;
  if (sign * value(start) >= 0 || sign * value(end) <= 0) return null;
  while (end - start > 50) {
    const middle = (start + end) / 2;
    if (sign * value(middle) < 0) start = middle;
    else end = middle;
  }
  return (start + end) / 2;
}

// At high latitudes altitude can turn slightly before or after the meridian.
function turningPoint(center, altitude, maximum) {
  let left = center - DAY_MS / 6;
  let right = center + DAY_MS / 6;
  const sign = maximum ? 1 : -1;
  while (right - left > 1_000) {
    const first = (2 * left + right) / 3;
    const second = (left + 2 * right) / 3;
    if (sign * altitude(first) < sign * altitude(second)) left = first;
    else right = second;
  }
  return (left + right) / 2;
}

function solarDay(meanNoon, observer) {
  const noon = transit(meanNoon);
  const position = (time) => horizontalCoordinates(time, observer);
  const altitude = (time) => position(time).altitudeDeg;
  const refine = Math.abs(observer.lat) >= 60 && Math.abs(observer.lat) < 90;
  const before = transit(meanNoon - DAY_MS / 2);
  const after = transit(meanNoon + DAY_MS / 2);
  const peak = refine ? turningPoint(noon, altitude, true) : noon;
  const morningStart = refine ? turningPoint(before, altitude, false) : before;
  const eveningEnd = refine ? turningPoint(after, altitude, false) : after;
  return {
    noon,
    morning: (angle) => root(morningStart, peak, (time) => altitude(time) - angle, true),
    evening: (angle) => root(peak, eveningEnd, (time) => altitude(time) - angle, false),
    afternoon: (factor) => root(noon, eveningEnd, (time) => {
      const sun = position(time);
      if (sun.altitudeDeg <= 0) return sun.altitudeDeg - 1;
      const noonShadow = Math.tan(Math.abs(observer.lat - sun.declinationDeg) * RAD);
      const target = Math.atan(1 / (factor + noonShadow)) / RAD;
      return sun.altitudeDeg - target;
    }, false),
  };
}

function event(time, status = 'computed') {
  return time === null ? { time: null, status: 'unresolved' } : { time: Math.round(time), status };
}

function calculatePrayerTimes(options) {
  const { date, timeZone, lat, lng, ramadan = false, highLatitudeRule = 'none' } = options;
  const observer = { lat, lng };
  validateObserver(observer);
  if (typeof timeZone !== 'string' || !timeZone) throw new TypeError('An explicit time zone is required');
  if (typeof ramadan !== 'boolean') throw new TypeError('ramadan must be a boolean');
  if (highLatitudeRule !== 'none' && !Object.hasOwn(NIGHT_RULES, highLatitudeRule)) {
    throw new RangeError('Unknown high-latitude rule');
  }
  const { profile, selection } = resolveProfile(options);
  const madhab = options.madhab ?? profile.madhab;
  if (madhab !== 'shafi' && madhab !== 'hanafi') throw new RangeError('Unknown Asr convention');
  const meanNoon = findMeanNoon(date, timeZone, lng);
  const day = solarDay(meanNoon, observer);
  const height = options.horizonElevationMetres ?? 0;
  if (!Number.isFinite(height) || height < 0) throw new RangeError('Expected a non-negative horizon elevation');
  const earthRadius = 6_371_000;
  const horizon = HORIZON - Math.acos(earthRadius / (earthRadius + height)) / RAD;
  const sunrise = day.morning(horizon);
  const sunset = day.evening(horizon);
  const interval = profile.isha.minutes;
  const ishaMinutes = ramadan ? profile.isha.ramadanMinutes ?? interval : interval;
  let fajr = event(day.morning(-profile.fajrAngle));
  let isha = interval === undefined
    ? event(day.evening(-profile.isha.angle))
    : event(sunset === null ? null : sunset + ishaMinutes * MINUTE_MS, 'fixed-interval');

  if (highLatitudeRule !== 'none') {
    const portion = NIGHT_RULES[highLatitudeRule];
    if (fajr.time === null && sunrise !== null) {
      const previousSunset = solarDay(meanNoon - DAY_MS, observer).evening(horizon);
      if (previousSunset !== null && previousSunset < sunrise) {
        fajr = event(sunrise - (sunrise - previousSunset) * portion(profile.fajrAngle), 'estimated');
      }
    }
    if (interval === undefined && isha.time === null && sunset !== null) {
      const nextSunrise = solarDay(meanNoon + DAY_MS, observer).morning(horizon);
      if (nextSunrise !== null && nextSunrise > sunset) {
        isha = event(sunset + (nextSunrise - sunset) * portion(profile.isha.angle), 'estimated');
      }
    }
  }

  return {
    date, timeZone, profile, selection, madhab, highLatitudeRule,
    prayers: {
      fajr,
      sunrise: event(sunrise),
      dhuhr: event(day.noon),
      asr: event(day.afternoon(madhab === 'hanafi' ? 2 : 1)),
      maghrib: event(sunset),
      isha,
    },
  };
}

module.exports = { calculatePrayerTimes };
};
defs['usno-app.cjs'] = (module, exports) => {
'use strict';

const { calculatePrayerTimes } = require('./prayer-times.cjs');
const { jordanHorizonElevation } = require('./jordan-horizon.cjs');
const {
  isCalibratedCountry,
  calculateCalibratedDay,
  resolveElevationFromGeo,
} = require('./calibrated-engine.cjs');
const { isManual } = require('./method-catalog.cjs');

// Manual choices are limited to documented methods; a saved Habous/Morocco choice falls back to the automatic route.
const profileIds = {
  UmmAlQura: 'umm-al-qura',
  Egyptian: 'egypt',
  MuslimWorldLeague: 'mwl',
  NorthAmerica: 'fcna-usa',
  Karachi: 'karachi',
  Turkey: 'turkey',
  Dubai: 'dubai',
  Kuwait: 'kuwait',
  Qatar: 'qatar',
};

function prayerOptions(location, config, date, timeZone) {
  const { lat, lng, countryCode, city } = location;
  const profileId = isManual(location) ? profileIds[location.calculationMethod] : undefined;
  const cityKey = ['دبي', 'dubai'].includes(city?.trim().toLowerCase()) ? 'dubai' : undefined;
  const madhab = config?.experimentalAsr?.[countryCode];
  let ramadan = false;
  try {
    ramadan =
      new Intl.DateTimeFormat('en-u-ca-islamic-umalqura', {
        timeZone,
        month: 'numeric',
      })
        .formatToParts(new Date(date + 'T12:00:00Z'))
        .find((part) => part.type === 'month')?.value === '9';
  } catch (_) {}
  return {
    lat,
    lng,
    date,
    timeZone,
    countryCode,
    cityKey,
    profileId,
    madhab,
    ramadan,
    horizonElevationMetres: jordanHorizonElevation(location),
    highLatitudeRule: Math.abs(Number(lat)) >= 48 ? 'angle' : 'none',
  };
}

function resolveCountryCitiesFallback(cc) {
  if (typeof globalThis.window !== 'undefined' && Array.isArray(globalThis.window.__MIHRAB_GEOGRAPHY_CITIES__?.[cc])) {
    return globalThis.window.__MIHRAB_GEOGRAPHY_CITIES__[cc];
  }
  return [];
}

function appPrayerTimes(location, config, date, timeZone, adjustments = {}) {
  const cc = String(location?.countryCode || '').trim().toUpperCase();
  if (isCalibratedCountry(cc) && !isManual(location)) {
    const elevationM = Number.isFinite(Number(location.elevationM))
      ? Number(location.elevationM)
      : resolveElevationFromGeo(location, resolveCountryCitiesFallback(cc));
    const cal = calculateCalibratedDay({
      countryCode: cc,
      lat: location.lat,
      lng: location.lng,
      elevationM,
      timeZone: location.timeZone || timeZone,
      dateStr: date,
      cityId: location.id,
      studyCityId: location.studyCityId,
      city: location.city,
      asciiName: location.asciiName,
      nativeName: location.nativeName,
      madhab: config?.experimentalAsr?.[cc],
    });
    return Object.fromEntries(
      Object.entries(cal.prayers).map(([key, value]) => [
        key,
        new Date(value.timeMs === null ? NaN : value.timeMs + (Number(adjustments[key]) || 0) * 60000),
      ]),
    );
  }

  const result = calculatePrayerTimes(prayerOptions(location, config, date, timeZone));
  return Object.fromEntries(
    Object.entries(result.prayers).map(([key, value]) => [
      key,
      new Date(value.time === null ? NaN : value.time + (Number(adjustments[key]) || 0) * 60000),
    ]),
  );
}

module.exports = { prayerOptions, appPrayerTimes };
};
window.MihrabPrayer = Object.assign({}, require('./usno-app.cjs'), require('./method-catalog.cjs'));
})();
