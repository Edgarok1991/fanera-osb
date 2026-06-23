const moduleID = "yadelivery";
const prefixClassName = "corsik_yaDeliveryMap";
const prefixModuleID = "corsik_yaDelivery";
const classNames = {
  map: `${prefixClassName}__map`,
  address: `${prefixClassName}__addressDelivery`,
  orderPrice: `${prefixClassName}__orderPrice`,
  orderWeight: `${prefixClassName}__orderWeight`,
  total: `${prefixModuleID}__total`,
  totalPrice: `${prefixModuleID}__total__price`,
  route: `${prefixModuleID}__route`,
  routeValue: `${prefixModuleID}__route__value`,
  /*leann andrewb new fields for page "Delivery and Payment"*/
  orderDeliveryStandart: `${prefixClassName}__orderDeliveryStandart`,
  orderManipulator: `${prefixClassName}__orderManipulator`,
  orderDeliveryFast: `${prefixClassName}__orderDeliveryFast`,
  orderDeliveryTime: `${prefixClassName}__orderDeliveryTime`,
  orderLoaderHouse: `${prefixClassName}__orderLoaderHouse`,
  orderLoaderElevator: `${prefixClassName}__orderLoaderElevator`,
  orderLoaderFloor: `${prefixClassName}__orderLoaderFloor`,
  orderLoaderFloorNumber: `${prefixClassName}__orderLoaderFloorNumber`,
  addToBasket: `${prefixClassName}__addToBasket`,
};

class YaDeliveryMapComponent {
  constructor(api) {
    this.api = api;
    this.total = {};
    this.isAddingToBasket = false;
    this.addressInput = document.getElementById(classNames.address);
    this.addToBasketBtn = document.getElementById(classNames.addToBasket);
    this.setSuggestionSettings();
    this.api.afterCalculate = this.onAfterCalculate;
  }

  setSuggestionSettings = () => {
    this.api.setSettings({
      ...this.getSettings(),
      yandex: {
        controls: true,
        options: {
          search: {
            size: "auto",
          },
        },
      },
      suggestionsFields: [
        {
          selector: `#${classNames.address}`,
          code: "ADDRESS",
        },
      ],
    });
  };

  init = () => {
    this.initEvents();
    this.applyBasketPrefill();
  };

  applyBasketPrefill = () => {
    const parameters = window.jsonMapsParameters || {};
    const total = parameters.TOTAL || {};
    const weightInput = document.getElementById(classNames.orderWeight);
    const priceInput = document.getElementById(classNames.orderPrice);
    const weight = Number(total.ORDER_WEIGHT) || 0;
    const price = Number(total.ORDER_TOTAL_PRICE) || 0;

    if (priceInput && price > 0 && !Number(priceInput.value)) {
      priceInput.value = price;
    }

    if (weightInput && weight > 0 && !Number(weightInput.value)) {
      weightInput.value = weight;
    }

    if (weightInput && Number(weightInput.value) > 0) {
      this.total.ORDER_WEIGHT = weightInput.value;
      if (priceInput && Number(priceInput.value) > 0) {
        this.total.PRICE_WITHOUT_DISCOUNT_VALUE = priceInput.value;
      }
      this.api.setResult({ TOTAL: this.total });
      this.recalculateAddress();
    }
  };

  /**
   * result after delivery calculation
   * @param resultCalculate
   */
  onAfterCalculate = (resultCalculate) => {
    const price = Number(resultCalculate?.delivery?.price) || this.getDisplayedDeliveryPrice();
    this.updateAddToBasketButton(price);
  };

  getDisplayedDeliveryPrice = () => {
    const priceNode = document.querySelector(`.${classNames.totalPrice}`);
    if (!priceNode) {
      return 0;
    }

    const normalized = String(priceNode.textContent || "")
      .replace(/\s/g, "")
      .replace(",", ".")
      .replace(/[^\d.]/g, "");

    const price = Number(normalized);
    return Number.isFinite(price) && price > 0 ? price : 0;
  };

  updateAddToBasketButton = (price = 0) => {
    if (!this.addToBasketBtn || this.isAddingToBasket) {
      return;
    }

    this.addToBasketBtn.disabled = !(Number(price) > 0);
  };

  addDeliveryToBasket = async () => {
    if (this.isAddingToBasket || !this.addToBasketBtn) {
      return;
    }

    const price = this.getDisplayedDeliveryPrice();
    if (price <= 0) {
      return;
    }

    const address = _.trim(this.addressInput?.value || "");
    this.isAddingToBasket = true;
    this.addToBasketBtn.disabled = true;
    this.addToBasketBtn.classList.add("loading");

    try {
      const response = await fetch("/local/ajax/add_delivery_to_basket.php", {
        method: "POST",
        credentials: "same-origin",
        headers: {
          "Content-Type": "application/json",
          "X-Requested-With": "XMLHttpRequest",
        },
        body: JSON.stringify({ price, address }),
      });

      let result = null;
      try {
        result = await response.json();
      } catch (error) {
        result = null;
      }

      if (!response.ok || !result || result.status !== "ok") {
        window.alert(
          (result && result.message) || "Не удалось добавить доставку в корзину"
        );
        return;
      }

      window.location.href = "/basket/";
    } catch (error) {
      window.alert("Не удалось добавить доставку в корзину");
    } finally {
      this.isAddingToBasket = false;
      this.addToBasketBtn.classList.remove("loading");
      this.updateAddToBasketButton(this.getDisplayedDeliveryPrice());
    }
  };

  getSettings = () => {
    const parameters = window.jsonMapsParameters;

    if (_.isEmpty(parameters)) {
      return null;
    }

    const isPageMap = parameters?.displayMap === "PAGE";
    if (isPageMap) {
      parameters.selectors = {
        map: `#${classNames.map}`,
      };
    }

    return parameters;
  };

  initEvents = () => {
    document
      .getElementById(classNames.orderPrice)
      .addEventListener(
        "change",
        this.setTotalValue("PRICE_WITHOUT_DISCOUNT_VALUE")
      );
    document
      .getElementById(classNames.orderWeight)
      .addEventListener("change", this.setTotalValue("ORDER_WEIGHT"));
    /*leann andrewb new fields for page "Delivery and Payment"*/
    document
      .getElementById(classNames.orderManipulator)
      .addEventListener("change", this.setTotalValue2());  
    document
      .getElementById(classNames.orderDeliveryFast)
      .addEventListener("change", this.setTotalValue2());    
    document
      .getElementById(classNames.orderDeliveryTime)
      .addEventListener("change", this.setTotalValue2());    
    document
      .getElementById(classNames.orderLoaderHouse)
      .addEventListener("change", this.setTotalValue2());  
    document
      .getElementById(classNames.orderLoaderElevator)
      .addEventListener("change", this.setTotalValue2());  
    document
      .getElementById(classNames.orderLoaderFloor)
      .addEventListener("change", this.setTotalValue2());      
    document
      .getElementById(classNames.orderLoaderFloorNumber)
      .addEventListener("change", this.setTotalValue2());      
    document
      .getElementById(classNames.orderDeliveryStandart)
      .addEventListener("change", this.setTotalValue2());
    if (this.addToBasketBtn) {
      this.addToBasketBtn.addEventListener("click", this.addDeliveryToBasket);
      this.updateAddToBasketButton(this.getDisplayedDeliveryPrice());
    }
  };

  recalculateAddress = () => {
    const address = _.trim(this.addressInput.value);
    if (address) {
      window.onCalculateRoute(address, true);
    }
  };

  setTotalValue = (name) => (e) => {
    const target = e.target;
    if (target.value > 0) {
      this.total[name] = target.value;
      this.api.setResult({ TOTAL: this.total });
      this.recalculateAddress();
    }
  };

  /*leann andrewb new fields for page "Delivery and Payment"*/
  setTotalValue2 = (name) => (e) => {
    const target = e.target;    
    if(target.id == "corsik_yaDeliveryMap__orderLoaderFloorNumber" && document.getElementById("corsik_yaDeliveryMap__orderLoaderFloor").checked == false){
      return false;
    }  
    if(target.id == "corsik_yaDeliveryMap__orderLoaderFloor" && (document.getElementById("corsik_yaDeliveryMap__orderLoaderFloorNumber").value > 0) == false){
      document.getElementById("floorEmptyError").style.display = "block";
    }else{
      document.getElementById("floorEmptyError").style.display = "none";
      this.api.setResult({ TOTAL: this.total });
      this.recalculateAddress();
    }    
  };
}

BX.ready(() => {
  const getApiYaDelivery = (name) => _.get(window, [moduleID, name], null);

  try {
    const yaDelivery = getApiYaDelivery("run");
    yaDelivery(true).then(() => {
      const api = getApiYaDelivery("api");
      const component = new YaDeliveryMapComponent(api);
      api.setSettings({ isCustomCalculate: true });
      			setTimeout(() => {
				component.init();
			}, 500);
    });
  } catch (e) {
    console.error(e);
  }
});
