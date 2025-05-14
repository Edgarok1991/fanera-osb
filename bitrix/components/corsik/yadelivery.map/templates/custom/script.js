const baseClassName = 'corsik_yaDeliveryMap';
const addressDeliveryClassName = `${baseClassName}__addressDelivery`;
const orderPriceClassName = `${baseClassName}__orderPrice`;
const orderWeightCLassName = `${baseClassName}__orderWeight`;
const mapClassName = `${baseClassName}__map`;
const YA_DELIVERY = 'yadelivery';

$(() => {
  const initComponent = () => {
    try {
      /**
       * Инициализирует и запуска подсказки и расчетов
       */
      const component = new YaDeliveryMapComponent();
      component.init();
    }
    catch (e) {
      console.error(e.message);
    }
  }

  BX.ready(initComponent);
});

class YaDeliveryMapComponent {
  constructor() {
    this.addressInput = $(`#${addressDeliveryClassName}`)
    this.mapDeliverySettings = {
      result: {
        schema: 'custom',
      },
      mapSettings: this.getMapSettings(),
      setSuggestionsFields: [
        {
          input: this.addressInput,
          code: 'ADDRESS',
        }
      ],
      afterCalculate: this.afterCalculate
    }
  }

  init = () => {
    this.mergeDeliverySettings(this.mapDeliverySettings);
    this.inputsHandler();
  }

  /**
   * result after delivery calculation
   * @param resultCalculate
   */
  afterCalculate = (resultCalculate) => {
    console.log(resultCalculate);
  }

  getMapSettings = () => {
    const parameters = _.get(window, 'jsonMapsParameters');
    if (parameters.displayMap === 'PAGE') {
      parameters.mapBlock = mapClassName;
    }
    return parameters;
  }

  /**
   * Object for initializing the module corsik.yadelivery
   * @param object
   * @returns {boolean}
   */
  mergeDeliverySettings = (object = {}) => {
    if (!_.has(window, YA_DELIVERY)) {
      return false;
    }
    window[YA_DELIVERY] = _.merge(window[YA_DELIVERY], object);
    console.log(window[YA_DELIVERY], 'start object');
  }

  inputsHandler = () => {
    $(document).on('change', `#${orderPriceClassName}`, this.setResultValue('ORDER_TOTAL_PRICE'));
    $(document).on('change', `#${orderWeightCLassName}`, this.setResultValue('ORDER_WEIGHT'));
    $(document).on('click', `input[name=PERSON_TYPE]`, this.recalculateAddress);
    $(document).on('click', `.recalculate`, this.recalculateAddress);
  }

  recalculateAddress = () => {
    const address = this.addressInput.val();
    if (_.trim(address)) {
      window.onCalculateRoute(address);
    }
  }

  setResultValue = (name) => (e) => {
    const target = e.target;
    if (target && !!target.value) {
      this.mergeDeliverySettings({
        result: { 'TOTAL': { [name]: target.value } }
      });
      setTimeout(() => {
        this.recalculateAddress();
      }, 150);
    }
  }
}