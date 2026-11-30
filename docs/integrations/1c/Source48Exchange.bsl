// 48Source exchange - sample common module for 1C:Enterprise 8.3 (server).
// NOT TESTED inside 1C. It shows the calls and the order of steps. Fill in the TODO parts for your configuration.
//
// Settings to keep in a constant or an information register, never in code:
//   BaseURL - host of 48Source, for example "procurement.example.az"
//   APIKey  - key with scopes read and write, from System > Integrations

#Область ПрограммныйИнтерфейс

// Scheduled job entry point: books approved invoices and reports them back.
Процедура ВыполнитьОбмен() Экспорт

	Настройки = НастройкиОбмена();
	Страница = 1;

	Пока Истина Цикл

		Ответ = Запрос48("GET", "/api/v1/invoices?status=approved&not_synced=1&per_page=50&page=" + Формат(Страница, "ЧГ=0"), Неопределено, Настройки);
		Если Ответ = Неопределено Тогда
			Прервать;
		КонецЕсли;

		Для Каждого Счет Из Ответ["data"] Цикл
			Попытка
				НомерВ1С = СоздатьДокументПоступления(Счет);
				Если ЗначениеЗаполнено(НомерВ1С) Тогда
					Тело = Новый Соответствие;
					Тело.Вставить("external_ref", НомерВ1С);
					Запрос48("POST", "/api/v1/invoices/" + Счет["number"] + "/synced", Тело, Настройки);
				КонецЕсли;
			Исключение
				ЗаписьЖурналаРегистрации("48Source.Exchange", УровеньЖурналаРегистрации.Ошибка, , , Счет["number"] + ": " + ПодробноеПредставлениеОшибки(ИнформацияОбОшибке()));
			КонецПопытки;
		КонецЦикла;

		// "not_synced" shrinks as invoices are marked, so the first page is read again until it is empty.
		Если Ответ["data"].Количество() = 0 Или Ответ["meta"]["last_page"] <= 1 Тогда
			Прервать;
		КонецЕсли;

	КонецЦикла;

КонецПроцедуры

// Call when the bank payment of an invoice is posted in 1C.
//   НомерСчета48 - number of the invoice in 48Source, for example "INV-2026-0007"
//   ДатаОплаты   - Date
//   НомерПлатежа - String, number of the payment document in 1C
Процедура СообщитьОбОплате(НомерСчета48, ДатаОплаты, НомерПлатежа) Экспорт

	Тело = Новый Соответствие;
	Тело.Вставить("paid_at", Формат(ДатаОплаты, "ДФ=yyyy-MM-dd"));
	Тело.Вставить("external_ref", НомерПлатежа);
	Запрос48("POST", "/api/v1/invoices/" + НомерСчета48 + "/paid", Тело, НастройкиОбмена());

КонецПроцедуры

#КонецОбласти

#Область СлужебныеПроцедурыИФункции

Функция НастройкиОбмена()

	// TODO: read from your constants. Do not keep the key in the module text.
	Настройки = Новый Структура;
	Настройки.Вставить("BaseURL", Константы.Source48BaseURL.Получить());
	Настройки.Вставить("APIKey", Константы.Source48APIKey.Получить());
	Возврат Настройки;

КонецФункции

// Sends one request. Returns the parsed JSON (Соответствие) or Неопределено when the call failed.
Функция Запрос48(Метод, Адрес, Тело, Настройки)

	Соединение = Новый HTTPСоединение(Настройки.BaseURL, 443, , , , 30, Новый ЗащищенноеСоединениеOpenSSL);

	Заголовки = Новый Соответствие;
	Заголовки.Вставить("Authorization", "Bearer " + Настройки.APIKey);
	Заголовки.Вставить("Accept", "application/json");
	Заголовки.Вставить("Content-Type", "application/json");

	HTTPЗапрос = Новый HTTPЗапрос(Адрес, Заголовки);

	Если Тело <> Неопределено Тогда
		Запись = Новый ЗаписьJSON;
		Запись.УстановитьСтроку();
		ЗаписатьJSON(Запись, Тело);
		HTTPЗапрос.УстановитьТелоИзСтроки(Запись.Закрыть(), КодировкаТекста.UTF8, ИспользованиеByteOrderMark.НеИспользовать);
	КонецЕсли;

	HTTPОтвет = Соединение.ВызватьHTTPМетод(Метод, HTTPЗапрос);
	ТекстОтвета = HTTPОтвет.ПолучитьТелоКакСтроку(КодировкаТекста.UTF8);

	Если HTTPОтвет.КодСостояния = 429 Тогда
		// Too many calls: stop this run, the next scheduled run continues.
		Возврат Неопределено;
	КонецЕсли;

	Если HTTPОтвет.КодСостояния < 200 Или HTTPОтвет.КодСостояния >= 300 Тогда
		ЗаписьЖурналаРегистрации("48Source.Exchange", УровеньЖурналаРегистрации.Ошибка, , , Метод + " " + Адрес + " -> " + HTTPОтвет.КодСостояния + " " + ТекстОтвета);
		Возврат Неопределено;
	КонецЕсли;

	Чтение = Новый ЧтениеJSON;
	Чтение.УстановитьСтроку(ТекстОтвета);
	Результат = ПрочитатьJSON(Чтение, Истина); // Истина: objects are read as Соответствие
	Чтение.Закрыть();
	Возврат Результат;

КонецФункции

// TODO: create the purchase document of YOUR configuration and return its number.
// Счет is the invoice as 48Source sends it:
//   Счет["number"], Счет["supplier_ref"], Счет["currency"], Счет["net"], Счет["tax"], Счет["to_pay"],
//   Счет["issued_on"], Счет["due_on"], Счет["purchase_order"],
//   Счет["supplier"]["external_ref"] - the counterparty code you sent with /suppliers/{id}/synced
//   Счет["lines"] - each with name, quantity, unit, unit_price, net, tax_code, tax, cost_centre, project, ledger_account
// Amounts are strings with a dot: use Число(Строка) to convert.
Функция СоздатьДокументПоступления(Счет)

	Контрагент = НайтиКонтрагента(Счет["supplier"]);
	Если Не ЗначениеЗаполнено(Контрагент) Тогда
		ВызватьИсключение "Counterparty not found for supplier " + Счет["supplier"]["name"];
	КонецЕсли;

	// Example for a configuration with the document "ПоступлениеТоваровУслуг". Adjust names and attributes.
	//
	// Документ = Документы.ПоступлениеТоваровУслуг.СоздатьДокумент();
	// Документ.Дата = ТекущаяДатаСеанса();
	// Документ.Контрагент = Контрагент;
	// Документ.НомерВходящегоДокумента = Счет["supplier_ref"];
	// Документ.Комментарий = "48Source " + Счет["number"] + ", order " + Счет["purchase_order"];
	// Для Каждого Строка Из Счет["lines"] Цикл
	//     НоваяСтрока = Документ.Услуги.Добавить();
	//     НоваяСтрока.Содержание = Строка["name"];
	//     НоваяСтрока.Количество = Число(Строка["quantity"]);
	//     НоваяСтрока.Цена = Число(Строка["unit_price"]);
	//     НоваяСтрока.Сумма = Число(Строка["net"]);
	//     НоваяСтрока.СуммаНДС = Число(Строка["tax"]);
	// КонецЦикла;
	// Документ.Записать(РежимЗаписиДокумента.Запись);
	// Возврат Документ.Номер;

	Возврат "";

КонецФункции

// TODO: find the counterparty. The simplest key is the code stored in 48Source as external_ref.
Функция НайтиКонтрагента(Поставщик)

	Если ЗначениеЗаполнено(Поставщик["external_ref"]) Тогда
		Возврат Справочники.Контрагенты.НайтиПоКоду(Поставщик["external_ref"]);
	КонецЕсли;

	Возврат Справочники.Контрагенты.НайтиПоНаименованию(Поставщик["name"], Истина);

КонецФункции

#КонецОбласти
