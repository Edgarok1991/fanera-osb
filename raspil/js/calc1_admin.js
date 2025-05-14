
; /* Start:"a:4:{s:4:"full";s:96:"/local/templates/fan_2020/components/bitrix/catalog.section/calc_whole/script.js?165039018450305";s:6:"source";s:80:"/local/templates/fan_2020/components/bitrix/catalog.section/calc_whole/script.js";s:3:"min";s:0:"";s:3:"map";s:0:"";}"*/
$(function() {
/* убираем отправку в корзину проделанную ранее 12/07.2024 fedot
  $('.bx_bt_button').on('click',function(){
    if ($("#ajax_basket").length){
      setTimeout(function(){
        reloadTopBasket('add', $('#ajax_basket'), 200, 5000, 'Y');
      },1000);
    }
  })
*/

//сброс в корзине на добавить при изменении полей
  $('.calc-custom-btn').on('click',function(){
    $(this).addClass('inbasket');
  })
  $('#depth-input-calc-whole').on('input',function(){
    $('.calc-custom-btn').removeClass('inbasket');
    $('.calc-custom-btn').show();
  })
  $('#bx_3966226736_13711_quantity').on('input',function(){
    $('.calc-custom-btn').removeClass('inbasket');
    $('.calc-custom-btn').show();
  })
  $('#bx_3966226736_13711_quant_up,#bx_3966226736_13711_quant_down').on('click',function(){
    $('.calc-custom-btn').removeClass('inbasket');
    $('.calc-custom-btn').show();
  })
  $('#dimensions-select').on('change',function(){
    $('.calc-custom-btn').removeClass('inbasket');
    $('.calc-custom-btn').show();
  })

  $(document).ready(function() {
    $('#calc-input-custom input[name="width"], #calc-input-custom input[name="length"], #calc-input-custom input[name="depth"], #calc-input-custom input[name="detail_quantity"]').on('input', function() {
        const width = parseFloat($('input[name="width"]').val());
        const length = parseFloat($('input[name="length"]').val());
        const depth = parseFloat($('input[name="depth"]').val());
        const detailQuantity = parseFloat($('input[name="detail_quantity"]').val());
        const errorContainer = $('#error-container');

        $('#calc-input-custom_to-basket a').removeClass('inbasket');
        $('#calc-input-custom_to-basket a').css('display','inline-block');
        
        // Очистка предыдущего сообщения об ошибке
        errorContainer.text('');

        // Проверка значений
        if (isNaN(width) || isNaN(length) || isNaN(depth) || isNaN(detailQuantity) || 
            width < 100 || length < 100 || detailQuantity <= 0 || depth < 3 || depth > 40) {
            
            if (width < 100) {
                errorContainer.append(`Значение в поле Ширина детали не может быть меньше 100 мм<br>`);
            }
            if (length < 100) {
                errorContainer.append(`Значение в поле Длина детали не может быть меньше 100 мм<br>`);
            }
            if (detailQuantity <= 0) {
                errorContainer.append(`Количество деталей должно быть больше 0<br>`);
            }
            if (depth < 3 || depth > 40) {
                errorContainer.append(`Значение в поле Глубина детали должно быть от 3 до 40 мм<br>`);
            }
            $('#bx_dr1').hide();
        } else {
            // Триггерим клик на кнопке, если все условия выполнены
            $('#calc-button').trigger('click');
        }
    });
});

	$('#bx_3966226736_13711_quant_up,#bx_3966226736_13711_quant_down').on('click',function(){
		 calcSawed();
		return;
	})
  function initSlider() {
    var startSlide = $('.sawed-variant-container.selected').parent().index() + 1;
    $("#sawed-variant").slidesjs({
      width      : 820,
      height     : 250,
      start: startSlide,
      pagination : {active : false},
      navigation : {
        active : true,
        effect : "slide"
      },
      effect     : {slide : {speed : 800}},
      callback: {
        loaded: function(number) {
          console.log('l');
        },
        start: function(number) {
          console.log('s');
        },
        complete: function(number) {
          console.log('c');
        }
      }
    });
  }
  function calcSawed() {
    if (!$('#depth-range-select-calc-whole').val()) {
      $('#error-container-calc-whole').html('Недопустимое значение толщины (допустимые значения от 3 до 40 мм)');
      return false;
    }
    $('#error-container-calc-whole').html('');
    var inData = $('#calc-input-calc-whole').serialize();
    $.post('/raspil/local/ajax/get_sawed_custom.php', inData, function(outData) {
      if(outData.not_in_list == 1){
        $('#bx_3966226736_13711').hide();
        return;
      }
      var curValue = $('#' + obSawedProduct.visual.QUANTITY_ID).val();
      obSawedProduct.product.id = outData.ID;
      obSawedProduct.product.name = outData.NAME;
      //obSawedProduct.currentBasisPrice.DISCOUNT_VALUE = outData.CATALOG_PRICE_1;
      //obSawedProduct.currentBasisPrice.VALUE = outData.CATALOG_PRICE_1;
      obSawedProduct.currentBasisPrice.DISCOUNT_VALUE = outData.curPrice;
      obSawedProduct.currentBasisPrice.VALUE = outData.curPrice;
      obSawedProduct.currentBasisPrice.DISCOUNT_DIFF = 0;
      obSawedProduct.currentBasisPrice.DISCOUNT_DIFF_PERCENT = 0;
      obSawedProduct.currentBasisPrice.CURRENCY = outData.CATALOG_CURRENCY_1;
      if (obSawedProduct.isDblQuantity) {
        curValue = Math.round(curValue * obSawedProduct.precisionFactor) / obSawedProduct.precisionFactor;
      }
      obSawedProduct.obQuantity.value = curValue;
      var calcPrice = {
        DISCOUNT_VALUE        : obSawedProduct.currentBasisPrice.DISCOUNT_VALUE * curValue,
        VALUE                 : obSawedProduct.currentBasisPrice.VALUE * curValue,
        DISCOUNT_DIFF         : obSawedProduct.currentBasisPrice.DISCOUNT_DIFF * curValue,
        DISCOUNT_DIFF_PERCENT : obSawedProduct.currentBasisPrice.DISCOUNT_DIFF_PERCENT,
        CURRENCY              : obSawedProduct.currentBasisPrice.CURRENCY
      };
      obSawedProduct.setPrice(calcPrice);
// 12.07.24  F
	let el_btn = $('#bx_3966226736_13711_buy_link');
	el_btn.attr('data-item',outData.ID);
  el_btn.attr('data-iblockid',outData.iblock_id);
  el_btn.attr('data-dimensions-select',$('#dimensions-select option:selected').val());
	//let quant = $('#bx_3966226736_13711_quantity').val();
	let quant = outData.curValue; // by vlad
	//el_btn.attr('data-quantity',(quant-1));// не понятно почему -1 сделал как есть см ниже
  el_btn.attr('data-quantity',(quant));
  el_btn.attr('data-detail_quantity',$('#bx_3966226736_13711_quantity').val());
  el_btn.attr('data-sawed-variant',$('.sawed-variant-container.selected').attr('data-value'));
// end


      $('.calc-result-whole .bx_price').text(outData.calculated); // by vlad
      
      $('.calc-result-whole').show();
    }, 'json');
  }

  initSlider();

  $('#dimensions-select').on('change', function() {
    var inData = {
      hlb_variant_input: $('input[name="hlb_variant_input"]').val(),
      dimensions_id: $('#dimensions-select option:checked').attr('data-id'),
      selected_variant: $('#sawed-variant-input').val()
    };
    $.post('/raspil/local/ajax/get_sawed_variant.php', inData, function(outData) {
      $("#sawed-variants-block").html(outData);
      initSlider();
      $('#sawed-variant-input').val($("#sawed-variants-block .selected").attr('data-value'));
      calcSawed();
    });
  });
  $('#bx_3966226736_13711_quantity').on('change',function(){
    //console.log('its');
    //let detail_quantity = Number($(this).val());
    //$('#bx_3966226736_13711_buy_link').attr('data-detail_quantity',detail_quantity);
  });
  $('#depth-input-calc-whole').on('input propertychange', function() {
    var depthValue = Number($(this).val());
    var selectedRangeValue = 0;
    $('#bx_3966226736_13711_buy_link').attr('data-depth',depthValue);
    $('#depth-range-select-calc-whole option').eq(0).prop('selected', true);
    $('#depth-range-select-calc-whole option:gt(0)').each(function() {
      var arRangeValues = $(this).html().split('-');
      var minValue = Number(arRangeValues[0].trim()), maxValue = Number(arRangeValues[1].trim());
      if (depthValue >= minValue && depthValue <= maxValue) {
        selectedRangeValue = $(this).val();
        $(this).prop('selected', true);
        return false;
      }
    });
    calcSawed();
  });
  
  $('.calc_step_one').on('click', function() {
      calcSawed();
  });
  $('#sawed-variants-block').on('click', '.sawed-variant-container', function() {
    if (!$(this).hasClass('selected')) {
      $('.sawed-variant-container.selected').removeClass('selected');
      $(this).addClass('selected');
      $('#sawed-variant-input').val($(this).attr('data-value'));
      calcSawed();
      $('.calc-custom-btn').removeClass('inbasket');
      $('.calc-custom-btn').css('display','inline-block');
    }
  });
});

(function(window) {

  if (!!window.JCCatalogSectionCalcWhole) {
    return;
  }

  var BasketButton = function(params) {
    BasketButton.superclass.constructor.apply(this, arguments);
    this.nameNode = BX.create('span', {
      props : {
        className : 'bx_medium bx_bt_button',
        id        : this.id
      },
      style : typeof(params.style) === 'object' ? params.style : {},
      text  : params.text
    });
    this.buttonNode = BX.create('span', {
      attrs    : {className : params.ownerClass},
      style    : {
        marginBottom : '0',
        borderBottom : '0 none transparent'
      },
      children : [this.nameNode],
      events   : this.contextEvents
    });
    if (BX.browser.IsIE()) {
      this.buttonNode.setAttribute("hideFocus", "hidefocus");
    }
  };
  //BX.extend(BasketButton, BX.PopupWindowButton);

  window.JCCatalogSectionCalcWhole = function(arParams) {
    this.productType = 0;
    this.showQuantity = true;
    this.showAbsent = true;
    this.secondPict = false;
    this.showOldPrice = false;
    this.showPercent = false;
    this.showSkuProps = false;
    this.basketAction = 'ADD';
    this.showClosePopup = false;
    this.useCompare = false;
    this.visual = {
      ID               : '',
      PICT_ID          : '',
      SECOND_PICT_ID   : '',
      QUANTITY_ID      : '',
      QUANTITY_UP_ID   : '',
      QUANTITY_DOWN_ID : '',
      PRICE_ID         : '',
      DSC_PERC         : '',
      SECOND_DSC_PERC  : '',
      DISPLAY_PROP_DIV : '',
      BASKET_PROP_DIV  : ''
    };
    this.product = {
      checkQuantity   : false,
      maxQuantity     : 0,
      stepQuantity    : 1,
      isDblQuantity   : false,
      canBuy          : true,
      canSubscription : true,
      name            : '',
      pict            : {},
      id              : 0,
      addUrl          : '',
      buyUrl          : ''
    };

    this.basketMode = '';
    this.basketData = {
      useProps      : false,
      emptyProps    : false,
      quantity      : 'quantity',
      props         : 'prop',
      basketUrl     : '',
      sku_props     : '',
      sku_props_var : 'basket_props',
      add_url       : '',
      buy_url       : ''
    };

    this.compareData = {
      compareUrl  : '',
      comparePath : ''
    };

    this.defaultPict = {
      pict       : null,
      secondPict : null
    };

    this.checkQuantity = false;
    this.maxQuantity = 0;
    this.stepQuantity = 1;
    this.isDblQuantity = false;
    this.canBuy = true;
    this.currentBasisPrice = {};
    this.canSubscription = true;
    this.precision = 6;
    this.precisionFactor = Math.pow(10, this.precision);

    this.offers = [];
    this.offerNum = 0;
    this.treeProps = [];
    this.obTreeRows = [];
    this.showCount = [];
    this.showStart = [];
    this.selectedValues = {};

    this.obProduct = null;
    this.obQuantity = null;
    this.obQuantityUp = null;
    this.obQuantityDown = null;
    this.obPict = null;
    this.obSecondPict = null;
    this.obPrice = null;
    this.obTree = null;
    this.obBuyBtn = null;
    this.obBasketActions = null;
    this.obNotAvail = null;
    this.obDscPerc = null;
    this.obSecondDscPerc = null;
    this.obSkuProps = null;
    this.obMeasure = null;
    this.obCompare = null;

    this.obPopupWin = null;
    this.basketUrl = '';
    this.basketParams = {};

    this.treeRowShowSize = 5;
    this.treeEnableArrow = {
      display : '',
      cursor  : 'pointer',
      opacity : 1
    };
    this.treeDisableArrow = {
      display : '',
      cursor  : 'default',
      opacity : 0.2
    };

    this.lastElement = false;
    this.containerHeight = 0;

    this.errorCode = 0;

    if ('object' === typeof arParams) {
      this.productType = parseInt(arParams.PRODUCT_TYPE, 10);
      this.showQuantity = arParams.SHOW_QUANTITY;
      this.showAbsent = arParams.SHOW_ABSENT;
      this.secondPict = !!arParams.SECOND_PICT;
      this.showOldPrice = !!arParams.SHOW_OLD_PRICE;
      this.showPercent = !!arParams.SHOW_DISCOUNT_PERCENT;
      this.showSkuProps = !!arParams.SHOW_SKU_PROPS;
      if (!!arParams.ADD_TO_BASKET_ACTION) {
        this.basketAction = arParams.ADD_TO_BASKET_ACTION;
      }
      this.showClosePopup = !!arParams.SHOW_CLOSE_POPUP;
      this.useCompare = !!arParams.DISPLAY_COMPARE;

      this.visual = arParams.VISUAL;

      switch (this.productType) {
        case 0://no catalog
        case 1://product
        case 2://set
          if (!!arParams.PRODUCT && 'object' === typeof(arParams.PRODUCT)) {
            if (this.showQuantity) {
              this.product.checkQuantity = arParams.PRODUCT.CHECK_QUANTITY;
              this.product.isDblQuantity = arParams.PRODUCT.QUANTITY_FLOAT;
              if (this.product.checkQuantity) {
                this.product.maxQuantity = (this.product.isDblQuantity ? parseFloat(arParams.PRODUCT.MAX_QUANTITY) : parseInt(arParams.PRODUCT.MAX_QUANTITY, 10));
              }
              this.product.stepQuantity = (this.product.isDblQuantity ? parseFloat(arParams.PRODUCT.STEP_QUANTITY) : parseInt(arParams.PRODUCT.STEP_QUANTITY, 10));

              this.checkQuantity = this.product.checkQuantity;
              this.isDblQuantity = this.product.isDblQuantity;
              this.maxQuantity = this.product.maxQuantity;
              this.stepQuantity = this.product.stepQuantity;
              if (this.isDblQuantity) {
                this.stepQuantity = Math.round(this.stepQuantity * this.precisionFactor) / this.precisionFactor;
              }
            }
            this.product.canBuy = arParams.PRODUCT.CAN_BUY;
            this.product.canSubscription = arParams.PRODUCT.SUBSCRIPTION;
            if (!!arParams.PRODUCT.BASIS_PRICE) {
              this.currentBasisPrice = arParams.PRODUCT.BASIS_PRICE;
            }

            this.canBuy = this.product.canBuy;
            this.canSubscription = this.product.canSubscription;

            this.product.name = arParams.PRODUCT.NAME;
            this.product.pict = arParams.PRODUCT.PICT;
            this.product.id = arParams.PRODUCT.ID;
            if (!!arParams.PRODUCT.ADD_URL) {
              this.product.addUrl = arParams.PRODUCT.ADD_URL;
            }
            if (!!arParams.PRODUCT.BUY_URL) {
              this.product.buyUrl = arParams.PRODUCT.BUY_URL;
            }
            if (!!arParams.BASKET && 'object' === typeof(arParams.BASKET)) {
              this.basketData.useProps = !!arParams.BASKET.ADD_PROPS;
              this.basketData.emptyProps = !!arParams.BASKET.EMPTY_PROPS;
            }
          } else {
            this.errorCode = -1;
          }
          break;
        case 3://sku
          if (!!arParams.OFFERS && BX.type.isArray(arParams.OFFERS)) {
            if (!!arParams.PRODUCT && 'object' === typeof(arParams.PRODUCT)) {
              this.product.name = arParams.PRODUCT.NAME;
              this.product.id = arParams.PRODUCT.ID;
            }
            this.offers = arParams.OFFERS;
            this.offerNum = 0;
            if (!!arParams.OFFER_SELECTED) {
              this.offerNum = parseInt(arParams.OFFER_SELECTED, 10);
            }
            if (isNaN(this.offerNum)) {
              this.offerNum = 0;
            }
            if (!!arParams.TREE_PROPS) {
              this.treeProps = arParams.TREE_PROPS;
            }
            if (!!arParams.DEFAULT_PICTURE) {
              this.defaultPict.pict = arParams.DEFAULT_PICTURE.PICTURE;
              this.defaultPict.secondPict = arParams.DEFAULT_PICTURE.PICTURE_SECOND;
            }
          }
          break;
        default:
          this.errorCode = -1;
      }
      if (!!arParams.BASKET && 'object' === typeof(arParams.BASKET)) {
        if (!!arParams.BASKET.QUANTITY) {
          this.basketData.quantity = arParams.BASKET.QUANTITY;
        }
        if (!!arParams.BASKET.PROPS) {
          this.basketData.props = arParams.BASKET.PROPS;
        }
        if (!!arParams.BASKET.BASKET_URL) {
          this.basketData.basketUrl = arParams.BASKET.BASKET_URL;
        }
        if (3 === this.productType) {
          if (!!arParams.BASKET.SKU_PROPS) {
            this.basketData.sku_props = arParams.BASKET.SKU_PROPS;
          }
        }
        if (!!arParams.BASKET.ADD_URL_TEMPLATE) {
          this.basketData.add_url = arParams.BASKET.ADD_URL_TEMPLATE;
        }
        if (!!arParams.BASKET.BUY_URL_TEMPLATE) {
          this.basketData.buy_url = arParams.BASKET.BUY_URL_TEMPLATE;
        }
        if (this.basketData.add_url === '' && this.basketData.buy_url === '') {
          this.errorCode = -1024;
        }
      }
      if (this.useCompare) {
        if (!!arParams.COMPARE && typeof(arParams.COMPARE) === 'object') {
          if (!!arParams.COMPARE.COMPARE_PATH) {
            this.compareData.comparePath = arParams.COMPARE.COMPARE_PATH;
          }
          if (!!arParams.COMPARE.COMPARE_URL_TEMPLATE) {
            this.compareData.compareUrl = arParams.COMPARE.COMPARE_URL_TEMPLATE;
          } else {
            this.useCompare = false;
          }
        } else {
          this.useCompare = false;
        }
      }

      this.lastElement = (!!arParams.LAST_ELEMENT && 'Y' === arParams.LAST_ELEMENT);
    }
    if (0 === this.errorCode) {
      BX.ready(BX.delegate(this.Init, this));
    }
  };

  window.JCCatalogSectionCalcWhole.prototype.Init = function() {
    var i = 0, strPrefix = '', TreeItems = null;

    this.obProduct = BX(this.visual.ID);
    if (!this.obProduct) {
      this.errorCode = -1;
    }
    //	this.obPict = BX(this.visual.PICT_ID);
    //	if (!this.obPict)
    //	{
    //		this.errorCode = -2;
    //	}
    //	if (this.secondPict && !!this.visual.SECOND_PICT_ID)
    //	{
    //		this.obSecondPict = BX(this.visual.SECOND_PICT_ID);
    //	}
    this.obPrice = BX(this.visual.PRICE_ID);
    if (!this.obPrice) {
      this.errorCode = -16;
    }
    if (this.showQuantity && !!this.visual.QUANTITY_ID) {
      this.obQuantity = BX(this.visual.QUANTITY_ID);
      if (!!this.visual.QUANTITY_UP_ID) {
        this.obQuantityUp = BX(this.visual.QUANTITY_UP_ID);
      }
      if (!!this.visual.QUANTITY_DOWN_ID) {
        this.obQuantityDown = BX(this.visual.QUANTITY_DOWN_ID);
      }
    }
    if (3 === this.productType && this.offers.length > 0) {
      /*
              if (!!this.visual.TREE_ID)
              {
                  this.obTree = BX(this.visual.TREE_ID);
                  if (!this.obTree)
                  {
                      this.errorCode = -256;
                  }
                  strPrefix = this.visual.TREE_ITEM_ID;
                  for (i = 0; i < this.treeProps.length; i++)
                  {
                      this.obTreeRows[i] = {
                          LEFT: BX(strPrefix+this.treeProps[i].ID+'_left'),
                          RIGHT: BX(strPrefix+this.treeProps[i].ID+'_right'),
                          LIST: BX(strPrefix+this.treeProps[i].ID+'_list'),
                          CONT: BX(strPrefix+this.treeProps[i].ID+'_cont')
                      };
                      if (!this.obTreeRows[i].LEFT || !this.obTreeRows[i].RIGHT || !this.obTreeRows[i].LIST || !this.obTreeRows[i].CONT)
                      {
                          this.errorCode = -512;
                          break;
                      }
                  }
              }
      */
      if (!!this.visual.QUANTITY_MEASURE) {
        this.obMeasure = BX(this.visual.QUANTITY_MEASURE);
      }
    }

    this.obBasketActions = BX(this.visual.BASKET_ACTIONS_ID);
    if (!!this.obBasketActions) {
      if (!!this.visual.BUY_ID) {
        this.obBuyBtn = BX(this.visual.BUY_ID);
      }
    }
    this.obNotAvail = BX(this.visual.NOT_AVAILABLE_MESS);

    if (this.showPercent) {
      if (!!this.visual.DSC_PERC) {
        this.obDscPerc = BX(this.visual.DSC_PERC);
      }
      if (this.secondPict && !!this.visual.SECOND_DSC_PERC) {
        this.obSecondDscPerc = BX(this.visual.SECOND_DSC_PERC);
      }
    }

    if (this.showSkuProps) {
      if (!!this.visual.DISPLAY_PROP_DIV) {
        this.obSkuProps = BX(this.visual.DISPLAY_PROP_DIV);
      }
    }

    if (0 === this.errorCode) {
      if (this.showQuantity) {
        if (!!this.obQuantityUp) {
          BX.bind(this.obQuantityUp, 'click', BX.delegate(this.QuantityUp, this));
        }
        if (!!this.obQuantityDown) {
          BX.bind(this.obQuantityDown, 'click', BX.delegate(this.QuantityDown, this));
        }
        if (!!this.obQuantity) {
          BX.bind(this.obQuantity, 'change', BX.delegate(this.QuantityChange, this));
        }
      }
      switch (this.productType) {
        case 1://product
          break;
        /*
                    case 3://sku
                        if (this.offers.length > 0)
                        {
                            TreeItems = BX.findChildren(this.obTree, {tagName: 'li'}, true);
                            if (!!TreeItems && 0 < TreeItems.length)
                            {
                                for (i = 0; i < TreeItems.length; i++)
                                {
                                    BX.bind(TreeItems[i], 'click', BX.delegate(this.SelectOfferProp, this));
                                }
                            }
                            for (i = 0; i < this.obTreeRows.length; i++)
                            {
                                BX.bind(this.obTreeRows[i].LEFT, 'click', BX.delegate(this.RowLeft, this));
                                BX.bind(this.obTreeRows[i].RIGHT, 'click', BX.delegate(this.RowRight, this));
                            }
                            this.SetCurrent();
                        }
                        break;
        */
      }
      if (!!this.obBuyBtn) {
        if (this.basketAction === 'ADD') BX.bind(this.obBuyBtn, 'click', BX.delegate(this.Add2Basket, this)); else BX.bind(this.obBuyBtn, 'click', BX.delegate(this.BuyBasket, this));
      }
      if (this.lastElement) {
        this.checkHeight();
        this.setHeight();
        BX.bind(window, 'resize', BX.delegate(this.checkHeight, this));
        BX.bind(this.obProduct.parentNode, 'mouseenter', BX.delegate(this.setHeight, this));
      }
      if (this.useCompare) {
        this.obCompare = BX(this.visual.COMPARE_LINK_ID);
        if (!!this.obCompare) BX.bind(this.obCompare, 'click', BX.proxy(this.Compare, this));
      }
    }
  };

  window.JCCatalogSectionCalcWhole.prototype.checkHeight = function() {
    BX.adjust(this.obProduct.parentNode, {style : {height : 'auto'}});
    this.containerHeight = parseInt(this.obProduct.parentNode.offsetHeight, 10);
    if (isNaN(this.containerHeight)) this.containerHeight = 0;
  };

  window.JCCatalogSectionCalcWhole.prototype.setHeight = function() {
    if (0 < this.containerHeight) BX.adjust(this.obProduct.parentNode, {style : {height : this.containerHeight + 'px'}});
  };

  window.JCCatalogSectionCalcWhole.prototype.QuantityUp = function() {
    var curValue = 0, boolSet = true, calcPrice;

    if (0 === this.errorCode && this.showQuantity && this.canBuy) {
      curValue = (this.isDblQuantity ? parseFloat(this.obQuantity.value) : parseInt(this.obQuantity.value, 10));
      if (!isNaN(curValue)) {
        curValue += this.stepQuantity;
        if (this.checkQuantity) {
          if (curValue > this.maxQuantity) {
            boolSet = false;
          }
        }
        if (boolSet) {
          if (this.isDblQuantity) {
            curValue = Math.round(curValue * this.precisionFactor) / this.precisionFactor;
          }
          this.obQuantity.value = curValue;
          calcPrice = {
            DISCOUNT_VALUE        : this.currentBasisPrice.DISCOUNT_VALUE * curValue,
            VALUE                 : this.currentBasisPrice.VALUE * curValue,
            DISCOUNT_DIFF         : this.currentBasisPrice.DISCOUNT_DIFF * curValue,
            DISCOUNT_DIFF_PERCENT : this.currentBasisPrice.DISCOUNT_DIFF_PERCENT,
            CURRENCY              : this.currentBasisPrice.CURRENCY
          };
          this.setPrice(calcPrice);
        }
      }
    }
  };

  window.JCCatalogSectionCalcWhole.prototype.QuantityDown = function() {
    var curValue = 0, boolSet = true, calcPrice;

    if (0 === this.errorCode && this.showQuantity && this.canBuy) {
      curValue = (this.isDblQuantity ? parseFloat(this.obQuantity.value) : parseInt(this.obQuantity.value, 10));
      if (!isNaN(curValue)) {
        curValue -= this.stepQuantity;
        if (curValue < this.stepQuantity) {
          boolSet = false;
        }
        if (boolSet) {
          if (this.isDblQuantity) {
            curValue = Math.round(curValue * this.precisionFactor) / this.precisionFactor;
          }
          this.obQuantity.value = curValue;
          calcPrice = {
            DISCOUNT_VALUE        : this.currentBasisPrice.DISCOUNT_VALUE * curValue,
            VALUE                 : this.currentBasisPrice.VALUE * curValue,
            DISCOUNT_DIFF         : this.currentBasisPrice.DISCOUNT_DIFF * curValue,
            DISCOUNT_DIFF_PERCENT : this.currentBasisPrice.DISCOUNT_DIFF_PERCENT,
            CURRENCY              : this.currentBasisPrice.CURRENCY
          };
          this.setPrice(calcPrice);
        }
      }
    }
  };

  window.JCCatalogSectionCalcWhole.prototype.QuantityChange = function() {
    var curValue = 0, calcPrice, intCount, count;

    if (0 === this.errorCode && this.showQuantity) {
      if (this.canBuy) {
        curValue = (this.isDblQuantity ? parseFloat(this.obQuantity.value) : parseInt(this.obQuantity.value, 10));
        if (!isNaN(curValue)) {
          if (this.checkQuantity) {
            if (curValue > this.maxQuantity) {
              curValue = this.maxQuantity;
            }
          }
          if (curValue < this.stepQuantity) {
            curValue = this.stepQuantity;
          } else {
            count = Math.round((curValue * this.precisionFactor) / this.stepQuantity) / this.precisionFactor;
            intCount = parseInt(count, 10);
            if (isNaN(intCount)) {
              intCount = 1;
              count = 1.1;
            }
            if (count > intCount) {
              curValue = (intCount <= 1 ? this.stepQuantity : intCount * this.stepQuantity);
              curValue = Math.round(curValue * this.precisionFactor) / this.precisionFactor;
            }
          }
          this.obQuantity.value = curValue;
        } else {
          this.obQuantity.value = this.stepQuantity;
        }
      } else {
        this.obQuantity.value = this.stepQuantity;
      }
      calcPrice = {
        DISCOUNT_VALUE        : this.currentBasisPrice.DISCOUNT_VALUE * this.obQuantity.value,
        VALUE                 : this.currentBasisPrice.VALUE * this.obQuantity.value,
        DISCOUNT_DIFF         : this.currentBasisPrice.DISCOUNT_DIFF * this.obQuantity.value,
        DISCOUNT_DIFF_PERCENT : this.currentBasisPrice.DISCOUNT_DIFF_PERCENT,
        CURRENCY              : this.currentBasisPrice.CURRENCY
      };
      this.setPrice(calcPrice);
    }
  };

  window.JCCatalogSectionCalcWhole.prototype.QuantitySet = function(index) {
    if (0 === this.errorCode) {
      this.canBuy = this.offers[index].CAN_BUY;
      if (this.canBuy) {
        if (!!this.obBasketActions) {
          BX.style(this.obBasketActions, 'display', '');
        }
        if (!!this.obNotAvail) {
          BX.style(this.obNotAvail, 'display', 'none');
        }
      } else {
        if (!!this.obBasketActions) {
          BX.style(this.obBasketActions, 'display', 'none');
        }
        if (!!this.obNotAvail) {
          BX.style(this.obNotAvail, 'display', '');
        }
      }
      if (this.showQuantity) {
        this.isDblQuantity = this.offers[index].QUANTITY_FLOAT;
        this.checkQuantity = this.offers[index].CHECK_QUANTITY;
        if (this.isDblQuantity) {
          this.maxQuantity = parseFloat(this.offers[index].MAX_QUANTITY);
          this.stepQuantity = Math.round(parseFloat(this.offers[index].STEP_QUANTITY) * this.precisionFactor) / this.precisionFactor;
        } else {
          this.maxQuantity = parseInt(this.offers[index].MAX_QUANTITY, 10);
          this.stepQuantity = parseInt(this.offers[index].STEP_QUANTITY, 10);
        }

        this.obQuantity.value = this.stepQuantity;
        this.obQuantity.disabled = !this.canBuy;
        if (!!this.obMeasure) {
          if (!!this.offers[index].MEASURE) {
            BX.adjust(this.obMeasure, {html : this.offers[index].MEASURE});
          } else {
            BX.adjust(this.obMeasure, {html : ''});
          }
        }
      }
      this.currentBasisPrice = this.offers[index].BASIS_PRICE;
    }
  };

  window.JCCatalogSectionCalcWhole.prototype.SelectOfferProp = function() {
    var i = 0, value = '', strTreeValue = '', arTreeItem = [], RowItems = null, target = BX.proxy_context;

    if (!!target && target.hasAttribute('data-treevalue')) {
      strTreeValue = target.getAttribute('data-treevalue');
      arTreeItem = strTreeValue.split('_');
      if (this.SearchOfferPropIndex(arTreeItem[0], arTreeItem[1])) {
        RowItems = BX.findChildren(target.parentNode, {tagName : 'li'}, false);
        if (!!RowItems && 0 < RowItems.length) {
          for (i = 0; i < RowItems.length; i++) {
            value = RowItems[i].getAttribute('data-onevalue');
            if (value === arTreeItem[1]) {
              BX.addClass(RowItems[i], 'bx_active');
            } else {
              BX.removeClass(RowItems[i], 'bx_active');
            }
          }
        }
      }
    }
  };

  window.JCCatalogSectionCalcWhole.prototype.SearchOfferPropIndex = function(strPropID, strPropValue) {
    var strName = '', arShowValues = false, i, j, arCanBuyValues = [], allValues = [], index = -1, arFilter = {}, tmpFilter = [];

    for (i = 0; i < this.treeProps.length; i++) {
      if (this.treeProps[i].ID === strPropID) {
        index = i;
        break;
      }
    }

    if (-1 < index) {
      for (i = 0; i < index; i++) {
        strName = 'PROP_' + this.treeProps[i].ID;
        arFilter[strName] = this.selectedValues[strName];
      }
      strName = 'PROP_' + this.treeProps[index].ID;
      arShowValues = this.GetRowValues(arFilter, strName);
      if (!arShowValues) {
        return false;
      }
      if (!BX.util.in_array(strPropValue, arShowValues)) {
        return false;
      }
      arFilter[strName] = strPropValue;
      for (i = index + 1; i < this.treeProps.length; i++) {
        strName = 'PROP_' + this.treeProps[i].ID;
        arShowValues = this.GetRowValues(arFilter, strName);
        if (!arShowValues) {
          return false;
        }
        allValues = [];
        if (this.showAbsent) {
          arCanBuyValues = [];
          tmpFilter = [];
          tmpFilter = BX.clone(arFilter, true);
          for (j = 0; j < arShowValues.length; j++) {
            tmpFilter[strName] = arShowValues[j];
            allValues[allValues.length] = arShowValues[j];
            if (this.GetCanBuy(tmpFilter)) arCanBuyValues[arCanBuyValues.length] = arShowValues[j];
          }
        } else {
          arCanBuyValues = arShowValues;
        }
        if (!!this.selectedValues[strName] && BX.util.in_array(this.selectedValues[strName], arCanBuyValues)) {
          arFilter[strName] = this.selectedValues[strName];
        } else {
          if (this.showAbsent) arFilter[strName] = (arCanBuyValues.length > 0 ? arCanBuyValues[0] : allValues[0]); else arFilter[strName] = arCanBuyValues[0];
        }
        this.UpdateRow(i, arFilter[strName], arShowValues, arCanBuyValues);
      }
      this.selectedValues = arFilter;
      this.ChangeInfo();
    }
    return true;
  };

  window.JCCatalogSectionCalcWhole.prototype.RowLeft = function() {
    var i = 0, strTreeValue = '', index = -1, target = BX.proxy_context;

    if (!!target && target.hasAttribute('data-treevalue')) {
      strTreeValue = target.getAttribute('data-treevalue');
      for (i = 0; i < this.treeProps.length; i++) {
        if (this.treeProps[i].ID === strTreeValue) {
          index = i;
          break;
        }
      }
      if (-1 < index && this.treeRowShowSize < this.showCount[index]) {
        if (0 > this.showStart[index]) {
          this.showStart[index]++;
          BX.adjust(this.obTreeRows[index].LIST, {style : {marginLeft : this.showStart[index] * 20 + '%'}});
          BX.adjust(this.obTreeRows[index].RIGHT, {style : this.treeEnableArrow});
        }

        if (0 <= this.showStart[index]) {
          BX.adjust(this.obTreeRows[index].LEFT, {style : this.treeDisableArrow});
        }
      }
    }
  };

  window.JCCatalogSectionCalcWhole.prototype.RowRight = function() {
    var i = 0, strTreeValue = '', index = -1, target = BX.proxy_context;

    if (!!target && target.hasAttribute('data-treevalue')) {
      strTreeValue = target.getAttribute('data-treevalue');
      for (i = 0; i < this.treeProps.length; i++) {
        if (this.treeProps[i].ID === strTreeValue) {
          index = i;
          break;
        }
      }
      if (-1 < index && this.treeRowShowSize < this.showCount[index]) {
        if ((this.treeRowShowSize - this.showStart[index]) < this.showCount[index]) {
          this.showStart[index]--;
          BX.adjust(this.obTreeRows[index].LIST, {style : {marginLeft : this.showStart[index] * 20 + '%'}});
          BX.adjust(this.obTreeRows[index].LEFT, {style : this.treeEnableArrow});
        }

        if ((this.treeRowShowSize - this.showStart[index]) >= this.showCount[index]) {
          BX.adjust(this.obTreeRows[index].RIGHT, {style : this.treeDisableArrow});
        }
      }
    }
  };

  window.JCCatalogSectionCalcWhole.prototype.UpdateRow = function(intNumber, activeID, showID, canBuyID) {
    var i = 0, showI = 0, value = '', countShow = 0, strNewLen = '', obData = {}, pictMode = false, extShowMode = false, isCurrent = false, selectIndex = 0,
      obLeft = this.treeEnableArrow, obRight = this.treeEnableArrow, currentShowStart = 0, RowItems = null;

    if (-1 < intNumber && intNumber < this.obTreeRows.length) {
      RowItems = BX.findChildren(this.obTreeRows[intNumber].LIST, {tagName : 'li'}, false);
      if (!!RowItems && 0 < RowItems.length) {
        pictMode = ('PICT' === this.treeProps[intNumber].SHOW_MODE);
        countShow = showID.length;
        extShowMode = this.treeRowShowSize < countShow;
        strNewLen = (extShowMode ? (100 / countShow) + '%' : '20%');
        obData = {
          props : {className : ''},
          style : {
            width : strNewLen
          }
        };
        if (pictMode) {
          obData.style.paddingTop = strNewLen;
        }
        for (i = 0; i < RowItems.length; i++) {
          value = RowItems[i].getAttribute('data-onevalue');
          isCurrent = (value === activeID);
          if (BX.util.in_array(value, canBuyID)) {
            obData.props.className = (isCurrent ? 'bx_active' : '');
          } else {
            obData.props.className = (isCurrent ? 'bx_active bx_missing' : 'bx_missing');
          }
          obData.style.display = 'none';
          if (BX.util.in_array(value, showID)) {
            obData.style.display = '';
            if (isCurrent) {
              selectIndex = showI;
            }
            showI++;
          }
          BX.adjust(RowItems[i], obData);
        }

        obData = {
          style : {
            width      : (extShowMode ? 20 * countShow : 100) + '%',
            marginLeft : '0%'
          }
        };
        if (pictMode) {
          BX.adjust(this.obTreeRows[intNumber].CONT, {props : {className : (extShowMode ? 'bx_item_detail_scu full' : 'bx_item_detail_scu')}});
        } else {
          BX.adjust(this.obTreeRows[intNumber].CONT, {props : {className : (extShowMode ? 'bx_item_detail_size full' : 'bx_item_detail_size')}});
        }
        if (extShowMode) {
          if (selectIndex + 1 === countShow) {
            obRight = this.treeDisableArrow;
          }
          if (this.treeRowShowSize <= selectIndex) {
            currentShowStart = this.treeRowShowSize - selectIndex - 1;
            obData.style.marginLeft = currentShowStart * 20 + '%';
          }
          if (0 === currentShowStart) {
            obLeft = this.treeDisableArrow;
          }
          BX.adjust(this.obTreeRows[intNumber].LEFT, {style : obLeft});
          BX.adjust(this.obTreeRows[intNumber].RIGHT, {style : obRight});
        } else {
          BX.adjust(this.obTreeRows[intNumber].LEFT, {style : {display : 'none'}});
          BX.adjust(this.obTreeRows[intNumber].RIGHT, {style : {display : 'none'}});
        }
        BX.adjust(this.obTreeRows[intNumber].LIST, obData);
        this.showCount[intNumber] = countShow;
        this.showStart[intNumber] = currentShowStart;
      }
    }
  };

  window.JCCatalogSectionCalcWhole.prototype.GetRowValues = function(arFilter, index) {
    var i = 0, j, arValues = [], boolSearch = false, boolOneSearch = true;

    if (0 === arFilter.length) {
      for (i = 0; i < this.offers.length; i++) {
        if (!BX.util.in_array(this.offers[i].TREE[index], arValues)) {
          arValues[arValues.length] = this.offers[i].TREE[index];
        }
      }
      boolSearch = true;
    } else {
      for (i = 0; i < this.offers.length; i++) {
        boolOneSearch = true;
        for (j in arFilter) {
          if (arFilter[j] !== this.offers[i].TREE[j]) {
            boolOneSearch = false;
            break;
          }
        }
        if (boolOneSearch) {
          if (!BX.util.in_array(this.offers[i].TREE[index], arValues)) {
            arValues[arValues.length] = this.offers[i].TREE[index];
          }
          boolSearch = true;
        }
      }
    }
    return (boolSearch ? arValues : false);
  };

  window.JCCatalogSectionCalcWhole.prototype.GetCanBuy = function(arFilter) {
    var i = 0, j, boolSearch = false, boolOneSearch = true;

    for (i = 0; i < this.offers.length; i++) {
      boolOneSearch = true;
      for (j in arFilter) {
        if (arFilter[j] !== this.offers[i].TREE[j]) {
          boolOneSearch = false;
          break;
        }
      }
      if (boolOneSearch) {
        if (this.offers[i].CAN_BUY) {
          boolSearch = true;
          break;
        }
      }
    }
    return boolSearch;
  };

  window.JCCatalogSectionCalcWhole.prototype.SetCurrent = function() {
    var i = 0, j = 0, arCanBuyValues = [], strName = '', arShowValues = false, arFilter = {}, tmpFilter = [], current = this.offers[this.offerNum].TREE;

    for (i = 0; i < this.treeProps.length; i++) {
      strName = 'PROP_' + this.treeProps[i].ID;
      arShowValues = this.GetRowValues(arFilter, strName);
      if (!arShowValues) {
        break;
      }
      if (BX.util.in_array(current[strName], arShowValues)) {
        arFilter[strName] = current[strName];
      } else {
        arFilter[strName] = arShowValues[0];
        this.offerNum = 0;
      }
      if (this.showAbsent) {
        arCanBuyValues = [];
        tmpFilter = [];
        tmpFilter = BX.clone(arFilter, true);
        for (j = 0; j < arShowValues.length; j++) {
          tmpFilter[strName] = arShowValues[j];
          if (this.GetCanBuy(tmpFilter)) {
            arCanBuyValues[arCanBuyValues.length] = arShowValues[j];
          }
        }
      } else {
        arCanBuyValues = arShowValues;
      }
      this.UpdateRow(i, arFilter[strName], arShowValues, arCanBuyValues);
    }
    this.selectedValues = arFilter;
    this.ChangeInfo();
  };

  window.JCCatalogSectionCalcWhole.prototype.ChangeInfo = function() {
    var i = 0, j, index = -1, boolOneSearch = true;

    for (i = 0; i < this.offers.length; i++) {
      boolOneSearch = true;
      for (j in this.selectedValues) {
        if (this.selectedValues[j] !== this.offers[i].TREE[j]) {
          boolOneSearch = false;
          break;
        }
      }
      if (boolOneSearch) {
        index = i;
        break;
      }
    }
    if (-1 < index) {
      if (!!this.obPict) {
        if (!!this.offers[index].PREVIEW_PICTURE) {
          BX.adjust(this.obPict, {style : {backgroundImage : 'url(' + this.offers[index].PREVIEW_PICTURE.SRC + ')'}});
        } else {
          BX.adjust(this.obPict, {style : {backgroundImage : 'url(' + this.defaultPict.pict.SRC + ')'}});
        }
      }
      if (this.secondPict && !!this.obSecondPict) {
        if (!!this.offers[index].PREVIEW_PICTURE_SECOND) {
          BX.adjust(this.obSecondPict, {style : {backgroundImage : 'url(' + this.offers[index].PREVIEW_PICTURE_SECOND.SRC + ')'}});
        } else if (!!this.offers[index].PREVIEW_PICTURE.SRC) {
          BX.adjust(this.obSecondPict, {style : {backgroundImage : 'url(' + this.offers[index].PREVIEW_PICTURE.SRC + ')'}});
        } else if (!!this.defaultPict.secondPict) {
          BX.adjust(this.obSecondPict, {style : {backgroundImage : 'url(' + this.defaultPict.secondPict.SRC + ')'}});
        } else {
          BX.adjust(this.obSecondPict, {style : {backgroundImage : 'url(' + this.defaultPict.pict.SRC + ')'}});
        }
      }
      if (this.showSkuProps && !!this.obSkuProps) {
        if (0 === this.offers[index].DISPLAY_PROPERTIES.length) {
          BX.adjust(this.obSkuProps, {
            style : {display : 'none'},
            html  : ''
          });
        } else {
          BX.adjust(this.obSkuProps, {
            style : {display : ''},
            html  : this.offers[index].DISPLAY_PROPERTIES
          });
        }
      }
      this.setPrice(this.offers[index].PRICE);
      this.offerNum = index;
      this.QuantitySet(this.offerNum);
    }
  };

  window.JCCatalogSectionCalcWhole.prototype.setPrice = function(price) {
    var strPrice, obData;

    if (!!this.obPrice) {
      strPrice = BX.Currency.currencyFormat(price.DISCOUNT_VALUE, price.CURRENCY, true);
      if (this.showOldPrice && (price.DISCOUNT_VALUE !== price.VALUE)) {
        strPrice += ' <span>' + BX.Currency.currencyFormat(price.VALUE, price.CURRENCY, true) + '</span>';
      }
      BX.adjust(this.obPrice, {html : strPrice});
      if (this.showPercent) {
        if (price.DISCOUNT_VALUE !== price.VALUE) {
          obData = {
            style : {
              display : ''
            },
            html  : price.DISCOUNT_DIFF_PERCENT
          };
        } else {
          obData = {
            style : {
              display : 'none'
            },
            html  : ''
          };
        }
        if (!!this.obDscPerc) {
          BX.adjust(this.obDscPerc, obData);
        }
        if (!!this.obSecondDscPerc) {
          BX.adjust(this.obSecondDscPerc, obData);
        }
      }
    }
  };

  window.JCCatalogSectionCalcWhole.prototype.Compare = function() {
    var compareParams, compareLink;
    if (!!this.compareData.compareUrl) {
      switch (this.productType) {
        case 0://no catalog
        case 1://product
        case 2://set
          compareLink = this.compareData.compareUrl.replace('#ID#', this.product.id.toString());
          break;
        case 3://sku
          compareLink = this.compareData.compareUrl.replace('#ID#', this.offers[this.offerNum].ID);
          break;
      }
      compareParams = {
        ajax_action : 'Y'
      };
      BX.ajax.loadJSON(compareLink, compareParams, BX.proxy(this.CompareResult, this));
    }
  };

  window.JCCatalogSectionCalcWhole.prototype.CompareResult = function(result) {
    var popupContent, popupButtons, popupTitle;
    if (!!this.obPopupWin) {
      this.obPopupWin.close();
    }
    if (typeof result !== 'object') {
      return false;
    }
    this.InitPopupWindow();
    popupTitle = {
      content : BX.create('div', {
        style : {
          marginRight : '30px',
          whiteSpace  : 'nowrap'
        },
        text  : BX.message('COMPARE_TITLE')
      })
    };
    if (result.STATUS === 'OK') {
      BX.onCustomEvent('OnCompareChange');
      popupContent = '<div style="width: 96%; margin: 10px 2%; text-align: center;"><p>' + BX.message('COMPARE_MESSAGE_OK') + '</p></div>';
      if (this.showClosePopup) {
        popupButtons = [
          new BasketButton({
            ownerClass : this.obProduct.parentNode.parentNode.className,
            text       : BX.message('BTN_MESSAGE_COMPARE_REDIRECT'),
            events     : {
              click : BX.delegate(this.CompareRedirect, this)
            },
            style      : {marginRight : '10px'}
          }), new BasketButton({
            ownerClass : this.obProduct.parentNode.parentNode.className,
            text       : BX.message('BTN_MESSAGE_CLOSE_POPUP'),
            events     : {
              click : BX.delegate(this.obPopupWin.close, this.obPopupWin)
            }
          })
        ];
      } else {
        popupButtons = [
          new BasketButton({
            ownerClass : this.obProduct.parentNode.parentNode.className,
            text       : BX.message('BTN_MESSAGE_COMPARE_REDIRECT'),
            events     : {
              click : BX.delegate(this.CompareRedirect, this)
            }
          })
        ];
      }
    } else {
      popupContent = '<div style="width: 96%; margin: 10px 2%; text-align: center;"><p>' + (!!result.MESSAGE ? result.MESSAGE : BX.message('COMPARE_UNKNOWN_ERROR')) + '</p></div>';
      popupButtons = [
        new BasketButton({
          ownerClass : this.obProduct.parentNode.parentNode.className,
          text       : BX.message('BTN_MESSAGE_CLOSE'),
          events     : {
            click : BX.delegate(this.obPopupWin.close, this.obPopupWin)
          }

        })
      ];
    }
    this.obPopupWin.setTitleBar(popupTitle);
    this.obPopupWin.setContent(popupContent);
    this.obPopupWin.setButtons(popupButtons);
    this.obPopupWin.show();
    return false;
  };

  window.JCCatalogSectionCalcWhole.prototype.CompareRedirect = function() {
    if (!!this.compareData.comparePath) {
      location.href = this.compareData.comparePath;
    } else {
      this.obPopupWin.close();
    }
  };

  window.JCCatalogSectionCalcWhole.prototype.InitBasketUrl = function() {
    this.basketUrl = (this.basketMode === 'ADD' ? this.basketData.add_url : this.basketData.buy_url);
    switch (this.productType) {
      case 1://product
      case 2://set
        this.basketUrl = this.basketUrl.replace('#ID#', this.product.id.toString());
        break;
      case 3://sku
        this.basketUrl = this.basketUrl.replace('#ID#', this.offers[this.offerNum].ID);
        break;
    }
    this.basketParams = {
      'ajax_basket' : 'Y'
    };
    if (this.showQuantity) {
      this.basketParams[this.basketData.quantity] = this.obQuantity.value;
    }
    if (!!this.basketData.sku_props) {
      this.basketParams[this.basketData.sku_props_var] = this.basketData.sku_props;
    }
  };

  window.JCCatalogSectionCalcWhole.prototype.FillBasketProps = function() {
    if (!this.visual.BASKET_PROP_DIV) {
      return;
    }
    var i = 0, propCollection = null, foundValues = false, obBasketProps = null;

    if (this.basketData.useProps && !this.basketData.emptyProps) {
      if (!!this.obPopupWin && !!this.obPopupWin.contentContainer) {
        obBasketProps = this.obPopupWin.contentContainer;
      }
    } else {
      obBasketProps = BX(this.visual.BASKET_PROP_DIV);
    }
    if (!!obBasketProps) {
      propCollection = obBasketProps.getElementsByTagName('select');
      if (!!propCollection && !!propCollection.length) {
        for (i = 0; i < propCollection.length; i++) {
          if (!propCollection[i].disabled) {
            switch (propCollection[i].type.toLowerCase()) {
              case 'select-one':
                this.basketParams[propCollection[i].name] = propCollection[i].value;
                foundValues = true;
                break;
              default:
                break;
            }
          }
        }
      }
      propCollection = obBasketProps.getElementsByTagName('input');
      if (!!propCollection && !!propCollection.length) {
        for (i = 0; i < propCollection.length; i++) {
          if (!propCollection[i].disabled) {
            switch (propCollection[i].type.toLowerCase()) {
              case 'hidden':
                this.basketParams[propCollection[i].name] = propCollection[i].value;
                foundValues = true;
                break;
              case 'radio':
                if (propCollection[i].checked) {
                  this.basketParams[propCollection[i].name] = propCollection[i].value;
                  foundValues = true;
                }
                break;
              default:
                break;
            }
          }
        }
      }
    }
    if (!foundValues) {
      this.basketParams[this.basketData.props] = [];
      this.basketParams[this.basketData.props][0] = 0;
    }
  };

  window.JCCatalogSectionCalcWhole.prototype.Add2Basket = function() {
    this.basketMode = 'ADD';
    this.Basket();

    //	yaCounter18018220.reachGoal('add2cart');
    //console.log("add to basket");
  };

  window.JCCatalogSectionCalcWhole.prototype.BuyBasket = function() {
    this.basketMode = 'BUY';
    this.Basket();
  };

  window.JCCatalogSectionCalcWhole.prototype.SendToBasket = function() {
    if (!this.canBuy) {
      return;
    }
    this.InitBasketUrl();
    this.FillBasketProps();
    console.log('send to basket');
    console.log(this.basketUrl);
    console.log(this.basketParams);
    return;//блокируем посыл вкорзину таким способом

    BX.ajax.loadJSON(this.basketUrl, this.basketParams, BX.delegate(this.BasketResult, this));
  };

  window.JCCatalogSectionCalcWhole.prototype.Basket = function() {
    var contentBasketProps = '';
    if (!this.canBuy) {
      return;
    }
    switch (this.productType) {
      case 1://product
      case 2://set
        if (this.basketData.useProps && !this.basketData.emptyProps) {
          this.InitPopupWindow();
          this.obPopupWin.setTitleBar({
            content : BX.create('div', {
              style : {
                marginRight : '30px',
                whiteSpace  : 'nowrap'
              },
              text  : BX.message('TITLE_BASKET_PROPS')
            })
          });
          if (BX(this.visual.BASKET_PROP_DIV)) {
            contentBasketProps = BX(this.visual.BASKET_PROP_DIV).innerHTML;
          }
          this.obPopupWin.setContent(contentBasketProps);
          this.obPopupWin.setButtons([
            new BasketButton({
              ownerClass : this.obProduct.parentNode.parentNode.className,
              text       : BX.message('BTN_MESSAGE_SEND_PROPS'),
              events     : {
                click : BX.delegate(this.SendToBasket, this)
              }
            })
          ]);
          this.obPopupWin.show();
        } else {
          this.SendToBasket();
        }
        break;
      case 3://sku
        this.SendToBasket();
        break;
    }
  };

  window.JCCatalogSectionCalcWhole.prototype.BasketResult = function(arResult) {
    var strContent = '', strPict = '', successful, buttons = [];

    if (!!this.obPopupWin) {
      this.obPopupWin.close();
    }
    if ('object' !== typeof arResult) {
      return false;
    }
    successful = (arResult.STATUS === 'OK');
    if (successful && this.basketAction === 'BUY') {
      this.BasketRedirect();
    } else {
      this.InitPopupWindow();
      if (successful) {
        BX.onCustomEvent('OnBasketChange');
        switch (this.productType) {
          case 1://
          case 2://
            strPict = this.product.pict.SRC;
            break;
          case 3:
            strPict = (!!this.offers[this.offerNum].PREVIEW_PICTURE ? this.offers[this.offerNum].PREVIEW_PICTURE.SRC : this.defaultPict.pict.SRC);
            break;
        }
        strContent = '<div style="width: 96%; margin: 10px 2%; text-align: center;"><img src="' + strPict + '" height="130" style="max-height:130px"><p>' + this.product.name + '</p></div>';
        if (this.showClosePopup) {
          buttons = [
            new BasketButton({
              ownerClass : 'goods-list',
              text       : BX.message("BTN_MESSAGE_BASKET_REDIRECT"),
              events     : {
                click : BX.delegate(this.BasketRedirect, this)
              },
              style      : {marginRight : '10px'}
            }), new BasketButton({
              //						ownerClass: this.obProduct.parentNode.parentNode.className,
              ownerClass : 'goods-list',
              text       : BX.message("BTN_MESSAGE_CLOSE_POPUP"),
              events     : {
                click : BX.delegate(this.obPopupWin.close, this.obPopupWin)
              }
            })
          ];
        } else {
          buttons = [
            new BasketButton({
              ownerClass : 'goods-list',
              text       : BX.message("BTN_MESSAGE_BASKET_REDIRECT"),
              events     : {
                click : BX.delegate(this.BasketRedirect, this)
              }
            })
          ];
        }
      } else {
        strContent = '<div style="width: 96%; margin: 10px 2%; text-align: center;"><p>' + (!!arResult.MESSAGE ? arResult.MESSAGE : BX.message('BASKET_UNKNOWN_ERROR')) + '</p></div>';
        buttons = [
          new BasketButton({
            ownerClass : this.obProduct.parentNode.parentNode.className,
            text       : BX.message('BTN_MESSAGE_CLOSE'),
            events     : {
              click : BX.delegate(this.obPopupWin.close, this.obPopupWin)
            }
          })
        ];
      }
      this.obPopupWin.setTitleBar({
        content : BX.create('div', {
          style : {
            marginRight : '30px',
            whiteSpace  : 'nowrap'
          },
          text  : (successful ? BX.message('TITLE_SUCCESSFUL') : BX.message('TITLE_ERROR'))
        })
      });
      this.obPopupWin.setContent(strContent);
      this.obPopupWin.setButtons(buttons);
      this.obPopupWin.show();
    }
  };

  window.JCCatalogSectionCalcWhole.prototype.BasketRedirect = function() {
    location.href = (!!this.basketData.basketUrl ? this.basketData.basketUrl : BX.message('BASKET_URL'));
  };

  window.JCCatalogSectionCalcWhole.prototype.InitPopupWindow = function() {
    if (!!this.obPopupWin) {
      return;
    }
    this.obPopupWin = BX.PopupWindowManager.create('CatalogSectionBasket_' + this.visual.ID, null, {
      autoHide   : false,
      offsetLeft : 0,
      offsetTop  : 0,
      overlay    : true,
      closeByEsc : true,
      titleBar   : true,
      closeIcon  : {
        top   : '10px',
        right : '10px'
      }
    });
  };
})(window);
/* End */
;
; /* Start:"a:4:{s:4:"full";s:97:"/local/templates/fan_2020/components/bitrix/catalog.section/calc_custom/script.js?155247456050981";s:6:"source";s:81:"/local/templates/fan_2020/components/bitrix/catalog.section/calc_custom/script.js";s:3:"min";s:0:"";s:3:"map";s:0:"";}"*/
$(function() {
  function objectifyForm(formArray) {//serialize data function

    var returnArray = {};
    for (var i = 0; i < formArray.length; i++) {
      returnArray[formArray[i]['name']] = formArray[i]['value'];
    }
    return returnArray;
  }

  function calcCustomSawed() {
    var arErrMsg = [];
    var inData = objectifyForm($('#calc-input-custom').serializeArray());
        
    if (isNaN(inData.width) || inData.width === 0) {
      arErrMsg.push("некорректно указана ширина");
    }
    if (inData.width === "") {
      arErrMsg.push("не указана ширина");
    }

    if (isNaN(inData.length) || inData.length === 0) {
      arErrMsg.push("некорректно указана длина");
    }
    if (inData.length === "") {
      arErrMsg.push("не указана длина");
    }

    if (isNaN(inData.depth) || inData.depth === 0) {
      arErrMsg.push("некорректно указана толщина");
    }
    if (inData.depth === "") {
      arErrMsg.push("не указана толщина");
    }

    if (inData.depth > 0 && (inData.depth_range === 0 || inData.depth_range === "")) {
      arErrMsg.push("указана толщина вне допустимого диаппазона (3-40 мм)");
    }

    if (isNaN(inData.detail_quantity) || inData.detail_quantity === 0) {
      arErrMsg.push("некорректно указано количество деталей");
    }
    if (inData.detail_quantity === "") {
      arErrMsg.push("не указано количество деталей");
    }

    if (arErrMsg.length > 0) {
      $('#error-container').html("Ошибка заполнения: " + arErrMsg.join(", "));
      return false;
    }
    else {
      $('#error-container').html('');
    }
    if(inData.depth<3){
      $('#error-container').html('Недопустимое значение толщины (допустимые значения от 3 до 40 мм)');
    }else{
      $('#error-container').html('');
    }
     // var curValue = (Number(inData.width) + Number(inData.length)) * Number(inData.detail_quantity) / 1000;
     let r = $('.calc-input-custom .calc-result');
     $.post('/raspil/local/ajax/get_sawed_custom.php', inData, function(outData) {
      
        if(outData.not_in_list == 1){
          $('#bx_dr1').hide();
          return;
        }
        r.find('.bx_price').html(outData.calculated);
        let b = r.find('.to-cart');
        b.attr('data-item',outData.ID);
        b.attr('data-item',outData.ID);
        b.attr('data-quantity',outData.curValue);
        b.attr('data-iblockid',outData.iblock_id);
        b.attr('data-length',$('#length-input').val());
        b.attr('data-width',$('#width-input').val());
        b.attr('data-width',$('#width-input').val());
        b.attr('data-depth',$('#depth-input').val());
        b.attr('data-detail_quantity',$('#detail-quantity-input').val());
    }, 'json');
    r.show();
  }

  $('#depth-input').on('change', function() {
    var depthValue = Number($(this).val());
    var selectedRangeValue = 0;
    $('#depth-range-select option').eq(0).prop('selected', true);
    $('#depth-range-select option:gt(0)').each(function() {
      var arRangeValues = $(this).html().split('-');
      var minValue = Number(arRangeValues[0].trim()), maxValue = Number(arRangeValues[1].trim());
      if (depthValue >= minValue && depthValue <= maxValue) {
        selectedRangeValue = $(this).val();
        $(this).prop('selected', true);
        return false;
      }
    });
  });

  $('#calc-button').on('click', function(e) {
    e.preventDefault();
    calcCustomSawed();
  });
  $('.add_to_basket_button').on('click', function() {
    var inData = $('#calc-input-custom').serialize();
    var obProd = window["ob_bx_"+$('#depth-range-select').val()];
    inData += "&product_id=" + obProd.product.id;
    $.post('/local/ajax/save_raspil_to_session.php', inData);
  })
});

(function(window) {

  if (!!window.JCCatalogSection) {
    return;
  }

  var BasketButton = function(params) {
    BasketButton.superclass.constructor.apply(this, arguments);
    this.nameNode = BX.create('span', {
      props : {
        className : 'bx_medium bx_bt_button',
        id        : this.id
      },
      style : typeof(params.style) === 'object' ? params.style : {},
      text  : params.text
    });
    this.buttonNode = BX.create('span', {
      attrs    : {className : params.ownerClass},
      style    : {
        marginBottom : '0',
        borderBottom : '0 none transparent'
      },
      children : [this.nameNode],
      events   : this.contextEvents
    });
    if (BX.browser.IsIE()) {
      this.buttonNode.setAttribute("hideFocus", "hidefocus");
    }
  };
  //BX.extend(BasketButton, BX.PopupWindowButton);

  window.JCCatalogSection = function(arParams) {
    this.productType = 0;
    this.showQuantity = true;
    this.showAbsent = true;
    this.secondPict = false;
    this.showOldPrice = false;
    this.showPercent = false;
    this.showSkuProps = false;
    this.basketAction = 'ADD';
    this.showClosePopup = false;
    this.useCompare = false;
    this.visual = {
      ID               : '',
      PICT_ID          : '',
      SECOND_PICT_ID   : '',
      QUANTITY_ID      : '',
      QUANTITY_UP_ID   : '',
      QUANTITY_DOWN_ID : '',
      PRICE_ID         : '',
      DSC_PERC         : '',
      SECOND_DSC_PERC  : '',
      DISPLAY_PROP_DIV : '',
      BASKET_PROP_DIV  : ''
    };
    this.product = {
      checkQuantity   : false,
      maxQuantity     : 0,
      stepQuantity    : 1,
      isDblQuantity   : false,
      canBuy          : true,
      canSubscription : true,
      name            : '',
      pict            : {},
      id              : 0,
      addUrl          : '',
      buyUrl          : ''
    };

    this.basketMode = '';
    this.basketData = {
      useProps      : false,
      emptyProps    : false,
      quantity      : 'quantity',
      props         : 'prop',
      basketUrl     : '',
      sku_props     : '',
      sku_props_var : 'basket_props',
      add_url       : '',
      buy_url       : ''
    };

    this.compareData = {
      compareUrl  : '',
      comparePath : ''
    };

    this.defaultPict = {
      pict       : null,
      secondPict : null
    };

    this.checkQuantity = false;
    this.maxQuantity = 0;
    this.stepQuantity = 1;
    this.isDblQuantity = false;
    this.canBuy = true;
    this.currentBasisPrice = {};
    this.canSubscription = true;
    this.precision = 6;
    this.precisionFactor = Math.pow(10, this.precision);

    this.offers = [];
    this.offerNum = 0;
    this.treeProps = [];
    this.obTreeRows = [];
    this.showCount = [];
    this.showStart = [];
    this.selectedValues = {};

    this.obProduct = null;
    this.obQuantity = null;
    this.obQuantityUp = null;
    this.obQuantityDown = null;
    this.obPict = null;
    this.obSecondPict = null;
    this.obPrice = null;
    this.obTree = null;
    this.obBuyBtn = null;
    this.obBasketActions = null;
    this.obNotAvail = null;
    this.obDscPerc = null;
    this.obSecondDscPerc = null;
    this.obSkuProps = null;
    this.obMeasure = null;
    this.obCompare = null;

    this.obPopupWin = null;
    this.basketUrl = '';
    this.basketParams = {};

    this.treeRowShowSize = 5;
    this.treeEnableArrow = {
      display : '',
      cursor  : 'pointer',
      opacity : 1
    };
    this.treeDisableArrow = {
      display : '',
      cursor  : 'default',
      opacity : 0.2
    };

    this.lastElement = false;
    this.containerHeight = 0;

    this.errorCode = 0;

    if ('object' === typeof arParams) {
      this.productType = parseInt(arParams.PRODUCT_TYPE, 10);
      this.showQuantity = arParams.SHOW_QUANTITY;
      this.showAbsent = arParams.SHOW_ABSENT;
      this.secondPict = !!arParams.SECOND_PICT;
      this.showOldPrice = !!arParams.SHOW_OLD_PRICE;
      this.showPercent = !!arParams.SHOW_DISCOUNT_PERCENT;
      this.showSkuProps = !!arParams.SHOW_SKU_PROPS;
      if (!!arParams.ADD_TO_BASKET_ACTION) {
        this.basketAction = arParams.ADD_TO_BASKET_ACTION;
      }
      this.showClosePopup = !!arParams.SHOW_CLOSE_POPUP;
      this.useCompare = !!arParams.DISPLAY_COMPARE;

      this.visual = arParams.VISUAL;

      switch (this.productType) {
        case 0://no catalog
        case 1://product
        case 2://set
          if (!!arParams.PRODUCT && 'object' === typeof(arParams.PRODUCT)) {
            if (this.showQuantity) {
              this.product.checkQuantity = arParams.PRODUCT.CHECK_QUANTITY;
              this.product.isDblQuantity = arParams.PRODUCT.QUANTITY_FLOAT;
              if (this.product.checkQuantity) {
                this.product.maxQuantity = (this.product.isDblQuantity ? parseFloat(arParams.PRODUCT.MAX_QUANTITY) : parseInt(arParams.PRODUCT.MAX_QUANTITY, 10));
              }
              this.product.stepQuantity = (this.product.isDblQuantity ? parseFloat(arParams.PRODUCT.STEP_QUANTITY) : parseInt(arParams.PRODUCT.STEP_QUANTITY, 10));

              this.checkQuantity = this.product.checkQuantity;
              this.isDblQuantity = this.product.isDblQuantity;
              this.maxQuantity = this.product.maxQuantity;
              this.stepQuantity = this.product.stepQuantity;
              if (this.isDblQuantity) {
                this.stepQuantity = Math.round(this.stepQuantity * this.precisionFactor) / this.precisionFactor;
              }
            }
            this.product.canBuy = arParams.PRODUCT.CAN_BUY;
            this.product.canSubscription = arParams.PRODUCT.SUBSCRIPTION;
            if (!!arParams.PRODUCT.BASIS_PRICE) {
              this.currentBasisPrice = arParams.PRODUCT.BASIS_PRICE;
            }

            this.canBuy = this.product.canBuy;
            this.canSubscription = this.product.canSubscription;

            this.product.name = arParams.PRODUCT.NAME;
            this.product.pict = arParams.PRODUCT.PICT;
            this.product.id = arParams.PRODUCT.ID;
            if (!!arParams.PRODUCT.ADD_URL) {
              this.product.addUrl = arParams.PRODUCT.ADD_URL;
            }
            if (!!arParams.PRODUCT.BUY_URL) {
              this.product.buyUrl = arParams.PRODUCT.BUY_URL;
            }
            if (!!arParams.BASKET && 'object' === typeof(arParams.BASKET)) {
              this.basketData.useProps = !!arParams.BASKET.ADD_PROPS;
              this.basketData.emptyProps = !!arParams.BASKET.EMPTY_PROPS;
            }
          } else {
            this.errorCode = -1;
          }
          break;
        case 3://sku
          if (!!arParams.OFFERS && BX.type.isArray(arParams.OFFERS)) {
            if (!!arParams.PRODUCT && 'object' === typeof(arParams.PRODUCT)) {
              this.product.name = arParams.PRODUCT.NAME;
              this.product.id = arParams.PRODUCT.ID;
            }
            this.offers = arParams.OFFERS;
            this.offerNum = 0;
            if (!!arParams.OFFER_SELECTED) {
              this.offerNum = parseInt(arParams.OFFER_SELECTED, 10);
            }
            if (isNaN(this.offerNum)) {
              this.offerNum = 0;
            }
            if (!!arParams.TREE_PROPS) {
              this.treeProps = arParams.TREE_PROPS;
            }
            if (!!arParams.DEFAULT_PICTURE) {
              this.defaultPict.pict = arParams.DEFAULT_PICTURE.PICTURE;
              this.defaultPict.secondPict = arParams.DEFAULT_PICTURE.PICTURE_SECOND;
            }
          }
          break;
        default:
          this.errorCode = -1;
      }
      if (!!arParams.BASKET && 'object' === typeof(arParams.BASKET)) {
        if (!!arParams.BASKET.QUANTITY) {
          this.basketData.quantity = arParams.BASKET.QUANTITY;
        }
        if (!!arParams.BASKET.PROPS) {
          this.basketData.props = arParams.BASKET.PROPS;
        }
        if (!!arParams.BASKET.BASKET_URL) {
          this.basketData.basketUrl = arParams.BASKET.BASKET_URL;
        }
        if (3 === this.productType) {
          if (!!arParams.BASKET.SKU_PROPS) {
            this.basketData.sku_props = arParams.BASKET.SKU_PROPS;
          }
        }
        if (!!arParams.BASKET.ADD_URL_TEMPLATE) {
          this.basketData.add_url = arParams.BASKET.ADD_URL_TEMPLATE;
        }
        if (!!arParams.BASKET.BUY_URL_TEMPLATE) {
          this.basketData.buy_url = arParams.BASKET.BUY_URL_TEMPLATE;
        }
        if (this.basketData.add_url === '' && this.basketData.buy_url === '') {
          this.errorCode = -1024;
        }
      }
      if (this.useCompare) {
        if (!!arParams.COMPARE && typeof(arParams.COMPARE) === 'object') {
          if (!!arParams.COMPARE.COMPARE_PATH) {
            this.compareData.comparePath = arParams.COMPARE.COMPARE_PATH;
          }
          if (!!arParams.COMPARE.COMPARE_URL_TEMPLATE) {
            this.compareData.compareUrl = arParams.COMPARE.COMPARE_URL_TEMPLATE;
          } else {
            this.useCompare = false;
          }
        } else {
          this.useCompare = false;
        }
      }

      this.lastElement = (!!arParams.LAST_ELEMENT && 'Y' === arParams.LAST_ELEMENT);
    }
    if (0 === this.errorCode) {
      BX.ready(BX.delegate(this.Init, this));
    }
  };

  window.JCCatalogSection.prototype.Init = function() {
    var i = 0, strPrefix = '', TreeItems = null;

    this.obProduct = BX(this.visual.ID);
    if (!this.obProduct) {
      this.errorCode = -1;
    }
    //	this.obPict = BX(this.visual.PICT_ID);
    //	if (!this.obPict)
    //	{
    //		this.errorCode = -2;
    //	}
    //	if (this.secondPict && !!this.visual.SECOND_PICT_ID)
    //	{
    //		this.obSecondPict = BX(this.visual.SECOND_PICT_ID);
    //	}
    this.obPrice = BX(this.visual.PRICE_ID);
    if (!this.obPrice) {
      this.errorCode = -16;
    }
    if (this.showQuantity && !!this.visual.QUANTITY_ID) {
      this.obQuantity = BX(this.visual.QUANTITY_ID);
      if (!!this.visual.QUANTITY_UP_ID) {
        this.obQuantityUp = BX(this.visual.QUANTITY_UP_ID);
      }
      if (!!this.visual.QUANTITY_DOWN_ID) {
        this.obQuantityDown = BX(this.visual.QUANTITY_DOWN_ID);
      }
    }
    if (3 === this.productType && this.offers.length > 0) {
      /*
              if (!!this.visual.TREE_ID)
              {
                  this.obTree = BX(this.visual.TREE_ID);
                  if (!this.obTree)
                  {
                      this.errorCode = -256;
                  }
                  strPrefix = this.visual.TREE_ITEM_ID;
                  for (i = 0; i < this.treeProps.length; i++)
                  {
                      this.obTreeRows[i] = {
                          LEFT: BX(strPrefix+this.treeProps[i].ID+'_left'),
                          RIGHT: BX(strPrefix+this.treeProps[i].ID+'_right'),
                          LIST: BX(strPrefix+this.treeProps[i].ID+'_list'),
                          CONT: BX(strPrefix+this.treeProps[i].ID+'_cont')
                      };
                      if (!this.obTreeRows[i].LEFT || !this.obTreeRows[i].RIGHT || !this.obTreeRows[i].LIST || !this.obTreeRows[i].CONT)
                      {
                          this.errorCode = -512;
                          break;
                      }
                  }
              }
      */
      if (!!this.visual.QUANTITY_MEASURE) {
        this.obMeasure = BX(this.visual.QUANTITY_MEASURE);
      }
    }

    this.obBasketActions = BX(this.visual.BASKET_ACTIONS_ID);
    if (!!this.obBasketActions) {
      if (!!this.visual.BUY_ID) {
        this.obBuyBtn = BX(this.visual.BUY_ID);
      }
    }
    this.obNotAvail = BX(this.visual.NOT_AVAILABLE_MESS);

    if (this.showPercent) {
      if (!!this.visual.DSC_PERC) {
        this.obDscPerc = BX(this.visual.DSC_PERC);
      }
      if (this.secondPict && !!this.visual.SECOND_DSC_PERC) {
        this.obSecondDscPerc = BX(this.visual.SECOND_DSC_PERC);
      }
    }

    if (this.showSkuProps) {
      if (!!this.visual.DISPLAY_PROP_DIV) {
        this.obSkuProps = BX(this.visual.DISPLAY_PROP_DIV);
      }
    }

    if (0 === this.errorCode) {
      if (this.showQuantity) {
        if (!!this.obQuantityUp) {
          BX.bind(this.obQuantityUp, 'click', BX.delegate(this.QuantityUp, this));
        }
        if (!!this.obQuantityDown) {
          BX.bind(this.obQuantityDown, 'click', BX.delegate(this.QuantityDown, this));
        }
        if (!!this.obQuantity) {
          BX.bind(this.obQuantity, 'change', BX.delegate(this.QuantityChange, this));
        }
      }
      switch (this.productType) {
        case 1://product
          break;
        /*
                    case 3://sku
                        if (this.offers.length > 0)
                        {
                            TreeItems = BX.findChildren(this.obTree, {tagName: 'li'}, true);
                            if (!!TreeItems && 0 < TreeItems.length)
                            {
                                for (i = 0; i < TreeItems.length; i++)
                                {
                                    BX.bind(TreeItems[i], 'click', BX.delegate(this.SelectOfferProp, this));
                                }
                            }
                            for (i = 0; i < this.obTreeRows.length; i++)
                            {
                                BX.bind(this.obTreeRows[i].LEFT, 'click', BX.delegate(this.RowLeft, this));
                                BX.bind(this.obTreeRows[i].RIGHT, 'click', BX.delegate(this.RowRight, this));
                            }
                            this.SetCurrent();
                        }
                        break;
        */
      }
      if (!!this.obBuyBtn) {
        if (this.basketAction === 'ADD') BX.bind(this.obBuyBtn, 'click', BX.delegate(this.Add2Basket, this)); else BX.bind(this.obBuyBtn, 'click', BX.delegate(this.BuyBasket, this));
      }
      if (this.lastElement) {
        this.checkHeight();
        this.setHeight();
        BX.bind(window, 'resize', BX.delegate(this.checkHeight, this));
        BX.bind(this.obProduct.parentNode, 'mouseenter', BX.delegate(this.setHeight, this));
      }
      if (this.useCompare) {
        this.obCompare = BX(this.visual.COMPARE_LINK_ID);
        if (!!this.obCompare) BX.bind(this.obCompare, 'click', BX.proxy(this.Compare, this));
      }
    }
  };

  window.JCCatalogSection.prototype.checkHeight = function() {
    BX.adjust(this.obProduct.parentNode, {style : {height : 'auto'}});
    this.containerHeight = parseInt(this.obProduct.parentNode.offsetHeight, 10);
    if (isNaN(this.containerHeight)) this.containerHeight = 0;
  };

  window.JCCatalogSection.prototype.setHeight = function() {
    if (0 < this.containerHeight) BX.adjust(this.obProduct.parentNode, {style : {height : this.containerHeight + 'px'}});
  };

  window.JCCatalogSection.prototype.QuantityUp = function() {
    var curValue = 0, boolSet = true, calcPrice;

    if (0 === this.errorCode && this.showQuantity && this.canBuy) {
      curValue = (this.isDblQuantity ? parseFloat(this.obQuantity.value) : parseInt(this.obQuantity.value, 10));
      if (!isNaN(curValue)) {
        curValue += this.stepQuantity;
        if (this.checkQuantity) {
          if (curValue > this.maxQuantity) {
            boolSet = false;
          }
        }
        if (boolSet) {
          if (this.isDblQuantity) {
            curValue = Math.round(curValue * this.precisionFactor) / this.precisionFactor;
          }
          this.obQuantity.value = curValue;
          calcPrice = {
            DISCOUNT_VALUE        : this.currentBasisPrice.DISCOUNT_VALUE * curValue,
            VALUE                 : this.currentBasisPrice.VALUE * curValue,
            DISCOUNT_DIFF         : this.currentBasisPrice.DISCOUNT_DIFF * curValue,
            DISCOUNT_DIFF_PERCENT : this.currentBasisPrice.DISCOUNT_DIFF_PERCENT,
            CURRENCY              : this.currentBasisPrice.CURRENCY
          };
          this.setPrice(calcPrice);
        }
      }
    }
  };

  window.JCCatalogSection.prototype.QuantityDown = function() {
    var curValue = 0, boolSet = true, calcPrice;

    if (0 === this.errorCode && this.showQuantity && this.canBuy) {
      curValue = (this.isDblQuantity ? parseFloat(this.obQuantity.value) : parseInt(this.obQuantity.value, 10));
      if (!isNaN(curValue)) {
        curValue -= this.stepQuantity;
        if (curValue < this.stepQuantity) {
          boolSet = false;
        }
        if (boolSet) {
          if (this.isDblQuantity) {
            curValue = Math.round(curValue * this.precisionFactor) / this.precisionFactor;
          }
          this.obQuantity.value = curValue;
          calcPrice = {
            DISCOUNT_VALUE        : this.currentBasisPrice.DISCOUNT_VALUE * curValue,
            VALUE                 : this.currentBasisPrice.VALUE * curValue,
            DISCOUNT_DIFF         : this.currentBasisPrice.DISCOUNT_DIFF * curValue,
            DISCOUNT_DIFF_PERCENT : this.currentBasisPrice.DISCOUNT_DIFF_PERCENT,
            CURRENCY              : this.currentBasisPrice.CURRENCY
          };
          this.setPrice(calcPrice);
        }
      }
    }
  };

  window.JCCatalogSection.prototype.QuantityChange = function() {
    var curValue = 0, calcPrice, intCount, count;

    if (0 === this.errorCode && this.showQuantity) {
      if (this.canBuy) {
        curValue = (this.isDblQuantity ? parseFloat(this.obQuantity.value) : parseInt(this.obQuantity.value, 10));
        if (!isNaN(curValue)) {
          if (this.checkQuantity) {
            if (curValue > this.maxQuantity) {
              curValue = this.maxQuantity;
            }
          }
          if (curValue < this.stepQuantity) {
            curValue = this.stepQuantity;
          } else {
            count = Math.round((curValue * this.precisionFactor) / this.stepQuantity) / this.precisionFactor;
            intCount = parseInt(count, 10);
            if (isNaN(intCount)) {
              intCount = 1;
              count = 1.1;
            }
            if (count > intCount) {
              curValue = (intCount <= 1 ? this.stepQuantity : intCount * this.stepQuantity);
              curValue = Math.round(curValue * this.precisionFactor) / this.precisionFactor;
            }
          }
          this.obQuantity.value = curValue;
        } else {
          this.obQuantity.value = this.stepQuantity;
        }
      } else {
        this.obQuantity.value = this.stepQuantity;
      }
      calcPrice = {
        DISCOUNT_VALUE        : this.currentBasisPrice.DISCOUNT_VALUE * this.obQuantity.value,
        VALUE                 : this.currentBasisPrice.VALUE * this.obQuantity.value,
        DISCOUNT_DIFF         : this.currentBasisPrice.DISCOUNT_DIFF * this.obQuantity.value,
        DISCOUNT_DIFF_PERCENT : this.currentBasisPrice.DISCOUNT_DIFF_PERCENT,
        CURRENCY              : this.currentBasisPrice.CURRENCY
      };
      this.setPrice(calcPrice);
    }
  };

  window.JCCatalogSection.prototype.QuantitySet = function(index) {
    if (0 === this.errorCode) {
      this.canBuy = this.offers[index].CAN_BUY;
      if (this.canBuy) {
        if (!!this.obBasketActions) {
          BX.style(this.obBasketActions, 'display', '');
        }
        if (!!this.obNotAvail) {
          BX.style(this.obNotAvail, 'display', 'none');
        }
      } else {
        if (!!this.obBasketActions) {
          BX.style(this.obBasketActions, 'display', 'none');
        }
        if (!!this.obNotAvail) {
          BX.style(this.obNotAvail, 'display', '');
        }
      }
      if (this.showQuantity) {
        this.isDblQuantity = this.offers[index].QUANTITY_FLOAT;
        this.checkQuantity = this.offers[index].CHECK_QUANTITY;
        if (this.isDblQuantity) {
          this.maxQuantity = parseFloat(this.offers[index].MAX_QUANTITY);
          this.stepQuantity = Math.round(parseFloat(this.offers[index].STEP_QUANTITY) * this.precisionFactor) / this.precisionFactor;
        } else {
          this.maxQuantity = parseInt(this.offers[index].MAX_QUANTITY, 10);
          this.stepQuantity = parseInt(this.offers[index].STEP_QUANTITY, 10);
        }

        this.obQuantity.value = this.stepQuantity;
        this.obQuantity.disabled = !this.canBuy;
        if (!!this.obMeasure) {
          if (!!this.offers[index].MEASURE) {
            BX.adjust(this.obMeasure, {html : this.offers[index].MEASURE});
          } else {
            BX.adjust(this.obMeasure, {html : ''});
          }
        }
      }
      this.currentBasisPrice = this.offers[index].BASIS_PRICE;
    }
  };

  window.JCCatalogSection.prototype.SelectOfferProp = function() {
    var i = 0, value = '', strTreeValue = '', arTreeItem = [], RowItems = null, target = BX.proxy_context;

    if (!!target && target.hasAttribute('data-treevalue')) {
      strTreeValue = target.getAttribute('data-treevalue');
      arTreeItem = strTreeValue.split('_');
      if (this.SearchOfferPropIndex(arTreeItem[0], arTreeItem[1])) {
        RowItems = BX.findChildren(target.parentNode, {tagName : 'li'}, false);
        if (!!RowItems && 0 < RowItems.length) {
          for (i = 0; i < RowItems.length; i++) {
            value = RowItems[i].getAttribute('data-onevalue');
            if (value === arTreeItem[1]) {
              BX.addClass(RowItems[i], 'bx_active');
            } else {
              BX.removeClass(RowItems[i], 'bx_active');
            }
          }
        }
      }
    }
  };

  window.JCCatalogSection.prototype.SearchOfferPropIndex = function(strPropID, strPropValue) {
    var strName = '', arShowValues = false, i, j, arCanBuyValues = [], allValues = [], index = -1, arFilter = {}, tmpFilter = [];

    for (i = 0; i < this.treeProps.length; i++) {
      if (this.treeProps[i].ID === strPropID) {
        index = i;
        break;
      }
    }

    if (-1 < index) {
      for (i = 0; i < index; i++) {
        strName = 'PROP_' + this.treeProps[i].ID;
        arFilter[strName] = this.selectedValues[strName];
      }
      strName = 'PROP_' + this.treeProps[index].ID;
      arShowValues = this.GetRowValues(arFilter, strName);
      if (!arShowValues) {
        return false;
      }
      if (!BX.util.in_array(strPropValue, arShowValues)) {
        return false;
      }
      arFilter[strName] = strPropValue;
      for (i = index + 1; i < this.treeProps.length; i++) {
        strName = 'PROP_' + this.treeProps[i].ID;
        arShowValues = this.GetRowValues(arFilter, strName);
        if (!arShowValues) {
          return false;
        }
        allValues = [];
        if (this.showAbsent) {
          arCanBuyValues = [];
          tmpFilter = [];
          tmpFilter = BX.clone(arFilter, true);
          for (j = 0; j < arShowValues.length; j++) {
            tmpFilter[strName] = arShowValues[j];
            allValues[allValues.length] = arShowValues[j];
            if (this.GetCanBuy(tmpFilter)) arCanBuyValues[arCanBuyValues.length] = arShowValues[j];
          }
        } else {
          arCanBuyValues = arShowValues;
        }
        if (!!this.selectedValues[strName] && BX.util.in_array(this.selectedValues[strName], arCanBuyValues)) {
          arFilter[strName] = this.selectedValues[strName];
        } else {
          if (this.showAbsent) arFilter[strName] = (arCanBuyValues.length > 0 ? arCanBuyValues[0] : allValues[0]); else arFilter[strName] = arCanBuyValues[0];
        }
        this.UpdateRow(i, arFilter[strName], arShowValues, arCanBuyValues);
      }
      this.selectedValues = arFilter;
      this.ChangeInfo();
    }
    return true;
  };

  window.JCCatalogSection.prototype.RowLeft = function() {
    var i = 0, strTreeValue = '', index = -1, target = BX.proxy_context;

    if (!!target && target.hasAttribute('data-treevalue')) {
      strTreeValue = target.getAttribute('data-treevalue');
      for (i = 0; i < this.treeProps.length; i++) {
        if (this.treeProps[i].ID === strTreeValue) {
          index = i;
          break;
        }
      }
      if (-1 < index && this.treeRowShowSize < this.showCount[index]) {
        if (0 > this.showStart[index]) {
          this.showStart[index]++;
          BX.adjust(this.obTreeRows[index].LIST, {style : {marginLeft : this.showStart[index] * 20 + '%'}});
          BX.adjust(this.obTreeRows[index].RIGHT, {style : this.treeEnableArrow});
        }

        if (0 <= this.showStart[index]) {
          BX.adjust(this.obTreeRows[index].LEFT, {style : this.treeDisableArrow});
        }
      }
    }
  };

  window.JCCatalogSection.prototype.RowRight = function() {
    var i = 0, strTreeValue = '', index = -1, target = BX.proxy_context;

    if (!!target && target.hasAttribute('data-treevalue')) {
      strTreeValue = target.getAttribute('data-treevalue');
      for (i = 0; i < this.treeProps.length; i++) {
        if (this.treeProps[i].ID === strTreeValue) {
          index = i;
          break;
        }
      }
      if (-1 < index && this.treeRowShowSize < this.showCount[index]) {
        if ((this.treeRowShowSize - this.showStart[index]) < this.showCount[index]) {
          this.showStart[index]--;
          BX.adjust(this.obTreeRows[index].LIST, {style : {marginLeft : this.showStart[index] * 20 + '%'}});
          BX.adjust(this.obTreeRows[index].LEFT, {style : this.treeEnableArrow});
        }

        if ((this.treeRowShowSize - this.showStart[index]) >= this.showCount[index]) {
          BX.adjust(this.obTreeRows[index].RIGHT, {style : this.treeDisableArrow});
        }
      }
    }
  };

  window.JCCatalogSection.prototype.UpdateRow = function(intNumber, activeID, showID, canBuyID) {
    var i = 0, showI = 0, value = '', countShow = 0, strNewLen = '', obData = {}, pictMode = false, extShowMode = false, isCurrent = false, selectIndex = 0,
      obLeft = this.treeEnableArrow, obRight = this.treeEnableArrow, currentShowStart = 0, RowItems = null;

    if (-1 < intNumber && intNumber < this.obTreeRows.length) {
      RowItems = BX.findChildren(this.obTreeRows[intNumber].LIST, {tagName : 'li'}, false);
      if (!!RowItems && 0 < RowItems.length) {
        pictMode = ('PICT' === this.treeProps[intNumber].SHOW_MODE);
        countShow = showID.length;
        extShowMode = this.treeRowShowSize < countShow;
        strNewLen = (extShowMode ? (100 / countShow) + '%' : '20%');
        obData = {
          props : {className : ''},
          style : {
            width : strNewLen
          }
        };
        if (pictMode) {
          obData.style.paddingTop = strNewLen;
        }
        for (i = 0; i < RowItems.length; i++) {
          value = RowItems[i].getAttribute('data-onevalue');
          isCurrent = (value === activeID);
          if (BX.util.in_array(value, canBuyID)) {
            obData.props.className = (isCurrent ? 'bx_active' : '');
          } else {
            obData.props.className = (isCurrent ? 'bx_active bx_missing' : 'bx_missing');
          }
          obData.style.display = 'none';
          if (BX.util.in_array(value, showID)) {
            obData.style.display = '';
            if (isCurrent) {
              selectIndex = showI;
            }
            showI++;
          }
          BX.adjust(RowItems[i], obData);
        }

        obData = {
          style : {
            width      : (extShowMode ? 20 * countShow : 100) + '%',
            marginLeft : '0%'
          }
        };
        if (pictMode) {
          BX.adjust(this.obTreeRows[intNumber].CONT, {props : {className : (extShowMode ? 'bx_item_detail_scu full' : 'bx_item_detail_scu')}});
        } else {
          BX.adjust(this.obTreeRows[intNumber].CONT, {props : {className : (extShowMode ? 'bx_item_detail_size full' : 'bx_item_detail_size')}});
        }
        if (extShowMode) {
          if (selectIndex + 1 === countShow) {
            obRight = this.treeDisableArrow;
          }
          if (this.treeRowShowSize <= selectIndex) {
            currentShowStart = this.treeRowShowSize - selectIndex - 1;
            obData.style.marginLeft = currentShowStart * 20 + '%';
          }
          if (0 === currentShowStart) {
            obLeft = this.treeDisableArrow;
          }
          BX.adjust(this.obTreeRows[intNumber].LEFT, {style : obLeft});
          BX.adjust(this.obTreeRows[intNumber].RIGHT, {style : obRight});
        } else {
          BX.adjust(this.obTreeRows[intNumber].LEFT, {style : {display : 'none'}});
          BX.adjust(this.obTreeRows[intNumber].RIGHT, {style : {display : 'none'}});
        }
        BX.adjust(this.obTreeRows[intNumber].LIST, obData);
        this.showCount[intNumber] = countShow;
        this.showStart[intNumber] = currentShowStart;
      }
    }
  };

  window.JCCatalogSection.prototype.GetRowValues = function(arFilter, index) {
    var i = 0, j, arValues = [], boolSearch = false, boolOneSearch = true;

    if (0 === arFilter.length) {
      for (i = 0; i < this.offers.length; i++) {
        if (!BX.util.in_array(this.offers[i].TREE[index], arValues)) {
          arValues[arValues.length] = this.offers[i].TREE[index];
        }
      }
      boolSearch = true;
    } else {
      for (i = 0; i < this.offers.length; i++) {
        boolOneSearch = true;
        for (j in arFilter) {
          if (arFilter[j] !== this.offers[i].TREE[j]) {
            boolOneSearch = false;
            break;
          }
        }
        if (boolOneSearch) {
          if (!BX.util.in_array(this.offers[i].TREE[index], arValues)) {
            arValues[arValues.length] = this.offers[i].TREE[index];
          }
          boolSearch = true;
        }
      }
    }
    return (boolSearch ? arValues : false);
  };

  window.JCCatalogSection.prototype.GetCanBuy = function(arFilter) {
    var i = 0, j, boolSearch = false, boolOneSearch = true;

    for (i = 0; i < this.offers.length; i++) {
      boolOneSearch = true;
      for (j in arFilter) {
        if (arFilter[j] !== this.offers[i].TREE[j]) {
          boolOneSearch = false;
          break;
        }
      }
      if (boolOneSearch) {
        if (this.offers[i].CAN_BUY) {
          boolSearch = true;
          break;
        }
      }
    }
    return boolSearch;
  };

  window.JCCatalogSection.prototype.SetCurrent = function() {
    var i = 0, j = 0, arCanBuyValues = [], strName = '', arShowValues = false, arFilter = {}, tmpFilter = [], current = this.offers[this.offerNum].TREE;

    for (i = 0; i < this.treeProps.length; i++) {
      strName = 'PROP_' + this.treeProps[i].ID;
      arShowValues = this.GetRowValues(arFilter, strName);
      if (!arShowValues) {
        break;
      }
      if (BX.util.in_array(current[strName], arShowValues)) {
        arFilter[strName] = current[strName];
      } else {
        arFilter[strName] = arShowValues[0];
        this.offerNum = 0;
      }
      if (this.showAbsent) {
        arCanBuyValues = [];
        tmpFilter = [];
        tmpFilter = BX.clone(arFilter, true);
        for (j = 0; j < arShowValues.length; j++) {
          tmpFilter[strName] = arShowValues[j];
          if (this.GetCanBuy(tmpFilter)) {
            arCanBuyValues[arCanBuyValues.length] = arShowValues[j];
          }
        }
      } else {
        arCanBuyValues = arShowValues;
      }
      this.UpdateRow(i, arFilter[strName], arShowValues, arCanBuyValues);
    }
    this.selectedValues = arFilter;
    this.ChangeInfo();
  };

  window.JCCatalogSection.prototype.ChangeInfo = function() {
    var i = 0, j, index = -1, boolOneSearch = true;

    for (i = 0; i < this.offers.length; i++) {
      boolOneSearch = true;
      for (j in this.selectedValues) {
        if (this.selectedValues[j] !== this.offers[i].TREE[j]) {
          boolOneSearch = false;
          break;
        }
      }
      if (boolOneSearch) {
        index = i;
        break;
      }
    }
    if (-1 < index) {
      if (!!this.obPict) {
        if (!!this.offers[index].PREVIEW_PICTURE) {
          BX.adjust(this.obPict, {style : {backgroundImage : 'url(' + this.offers[index].PREVIEW_PICTURE.SRC + ')'}});
        } else {
          BX.adjust(this.obPict, {style : {backgroundImage : 'url(' + this.defaultPict.pict.SRC + ')'}});
        }
      }
      if (this.secondPict && !!this.obSecondPict) {
        if (!!this.offers[index].PREVIEW_PICTURE_SECOND) {
          BX.adjust(this.obSecondPict, {style : {backgroundImage : 'url(' + this.offers[index].PREVIEW_PICTURE_SECOND.SRC + ')'}});
        } else if (!!this.offers[index].PREVIEW_PICTURE.SRC) {
          BX.adjust(this.obSecondPict, {style : {backgroundImage : 'url(' + this.offers[index].PREVIEW_PICTURE.SRC + ')'}});
        } else if (!!this.defaultPict.secondPict) {
          BX.adjust(this.obSecondPict, {style : {backgroundImage : 'url(' + this.defaultPict.secondPict.SRC + ')'}});
        } else {
          BX.adjust(this.obSecondPict, {style : {backgroundImage : 'url(' + this.defaultPict.pict.SRC + ')'}});
        }
      }
      if (this.showSkuProps && !!this.obSkuProps) {
        if (0 === this.offers[index].DISPLAY_PROPERTIES.length) {
          BX.adjust(this.obSkuProps, {
            style : {display : 'none'},
            html  : ''
          });
        } else {
          BX.adjust(this.obSkuProps, {
            style : {display : ''},
            html  : this.offers[index].DISPLAY_PROPERTIES
          });
        }
      }
      this.setPrice(this.offers[index].PRICE);
      this.offerNum = index;
      this.QuantitySet(this.offerNum);
    }
  };

  window.JCCatalogSection.prototype.setPrice = function(price) {
    var strPrice, obData;

    if (!!this.obPrice) {
      strPrice = BX.Currency.currencyFormat(price.DISCOUNT_VALUE, price.CURRENCY, true);
      if (this.showOldPrice && (price.DISCOUNT_VALUE !== price.VALUE)) {
        strPrice += ' <span>' + BX.Currency.currencyFormat(price.VALUE, price.CURRENCY, true) + '</span>';
      }
      BX.adjust(this.obPrice, {html : strPrice});
      if (this.showPercent) {
        if (price.DISCOUNT_VALUE !== price.VALUE) {
          obData = {
            style : {
              display : ''
            },
            html  : price.DISCOUNT_DIFF_PERCENT
          };
        } else {
          obData = {
            style : {
              display : 'none'
            },
            html  : ''
          };
        }
        if (!!this.obDscPerc) {
          BX.adjust(this.obDscPerc, obData);
        }
        if (!!this.obSecondDscPerc) {
          BX.adjust(this.obSecondDscPerc, obData);
        }
      }
    }
  };

  window.JCCatalogSection.prototype.Compare = function() {
    var compareParams, compareLink;
    if (!!this.compareData.compareUrl) {
      switch (this.productType) {
        case 0://no catalog
        case 1://product
        case 2://set
          compareLink = this.compareData.compareUrl.replace('#ID#', this.product.id.toString());
          break;
        case 3://sku
          compareLink = this.compareData.compareUrl.replace('#ID#', this.offers[this.offerNum].ID);
          break;
      }
      compareParams = {
        ajax_action : 'Y'
      };
      BX.ajax.loadJSON(compareLink, compareParams, BX.proxy(this.CompareResult, this));
    }
  };

  window.JCCatalogSection.prototype.CompareResult = function(result) {
    var popupContent, popupButtons, popupTitle;
    if (!!this.obPopupWin) {
      this.obPopupWin.close();
    }
    if (typeof result !== 'object') {
      return false;
    }
    this.InitPopupWindow();
    popupTitle = {
      content : BX.create('div', {
        style : {
          marginRight : '30px',
          whiteSpace  : 'nowrap'
        },
        text  : BX.message('COMPARE_TITLE')
      })
    };
    if (result.STATUS === 'OK') {
      BX.onCustomEvent('OnCompareChange');
      popupContent = '<div style="width: 96%; margin: 10px 2%; text-align: center;"><p>' + BX.message('COMPARE_MESSAGE_OK') + '</p></div>';
      if (this.showClosePopup) {
        popupButtons = [
          new BasketButton({
            ownerClass : this.obProduct.parentNode.parentNode.className,
            text       : BX.message('BTN_MESSAGE_COMPARE_REDIRECT'),
            events     : {
              click : BX.delegate(this.CompareRedirect, this)
            },
            style      : {marginRight : '10px'}
          }), new BasketButton({
            ownerClass : this.obProduct.parentNode.parentNode.className,
            text       : BX.message('BTN_MESSAGE_CLOSE_POPUP'),
            events     : {
              click : BX.delegate(this.obPopupWin.close, this.obPopupWin)
            }
          })
        ];
      } else {
        popupButtons = [
          new BasketButton({
            ownerClass : this.obProduct.parentNode.parentNode.className,
            text       : BX.message('BTN_MESSAGE_COMPARE_REDIRECT'),
            events     : {
              click : BX.delegate(this.CompareRedirect, this)
            }
          })
        ];
      }
    } else {
      popupContent = '<div style="width: 96%; margin: 10px 2%; text-align: center;"><p>' + (!!result.MESSAGE ? result.MESSAGE : BX.message('COMPARE_UNKNOWN_ERROR')) + '</p></div>';
      popupButtons = [
        new BasketButton({
          ownerClass : this.obProduct.parentNode.parentNode.className,
          text       : BX.message('BTN_MESSAGE_CLOSE'),
          events     : {
            click : BX.delegate(this.obPopupWin.close, this.obPopupWin)
          }

        })
      ];
    }
    this.obPopupWin.setTitleBar(popupTitle);
    this.obPopupWin.setContent(popupContent);
    this.obPopupWin.setButtons(popupButtons);
    this.obPopupWin.show();
    return false;
  };

  window.JCCatalogSection.prototype.CompareRedirect = function() {
    if (!!this.compareData.comparePath) {
      location.href = this.compareData.comparePath;
    } else {
      this.obPopupWin.close();
    }
  };

  window.JCCatalogSection.prototype.InitBasketUrl = function() {
    this.basketUrl = (this.basketMode === 'ADD' ? this.basketData.add_url : this.basketData.buy_url);
    switch (this.productType) {
      case 1://product
      case 2://set
        this.basketUrl = this.basketUrl.replace('#ID#', this.product.id.toString());
        break;
      case 3://sku
        this.basketUrl = this.basketUrl.replace('#ID#', this.offers[this.offerNum].ID);
        break;
    }
    this.basketParams = {
      'ajax_basket' : 'Y'
    };
    if (this.showQuantity) {
      this.basketParams[this.basketData.quantity] = this.obQuantity.value;
    }
    if (!!this.basketData.sku_props) {
      this.basketParams[this.basketData.sku_props_var] = this.basketData.sku_props;
    }
  };

  window.JCCatalogSection.prototype.FillBasketProps = function() {
    if (!this.visual.BASKET_PROP_DIV) {
      return;
    }
    var i = 0, propCollection = null, foundValues = false, obBasketProps = null;

    if (this.basketData.useProps && !this.basketData.emptyProps) {
      if (!!this.obPopupWin && !!this.obPopupWin.contentContainer) {
        obBasketProps = this.obPopupWin.contentContainer;
      }
    } else {
      obBasketProps = BX(this.visual.BASKET_PROP_DIV);
    }
    if (!!obBasketProps) {
      propCollection = obBasketProps.getElementsByTagName('select');
      if (!!propCollection && !!propCollection.length) {
        for (i = 0; i < propCollection.length; i++) {
          if (!propCollection[i].disabled) {
            switch (propCollection[i].type.toLowerCase()) {
              case 'select-one':
                this.basketParams[propCollection[i].name] = propCollection[i].value;
                foundValues = true;
                break;
              default:
                break;
            }
          }
        }
      }
      propCollection = obBasketProps.getElementsByTagName('input');
      if (!!propCollection && !!propCollection.length) {
        for (i = 0; i < propCollection.length; i++) {
          if (!propCollection[i].disabled) {
            switch (propCollection[i].type.toLowerCase()) {
              case 'hidden':
                this.basketParams[propCollection[i].name] = propCollection[i].value;
                foundValues = true;
                break;
              case 'radio':
                if (propCollection[i].checked) {
                  this.basketParams[propCollection[i].name] = propCollection[i].value;
                  foundValues = true;
                }
                break;
              default:
                break;
            }
          }
        }
      }
    }
    if (!foundValues) {
      this.basketParams[this.basketData.props] = [];
      this.basketParams[this.basketData.props][0] = 0;
    }
  };

  window.JCCatalogSection.prototype.Add2Basket = function() {
    this.basketMode = 'ADD';
    this.Basket();

    //	yaCounter18018220.reachGoal('add2cart');
    //console.log("add to basket");
  };

  window.JCCatalogSection.prototype.BuyBasket = function() {
    this.basketMode = 'BUY';
    this.Basket();
  };

  window.JCCatalogSection.prototype.SendToBasket = function() {
    if (!this.canBuy) {
      return;
    }
    this.InitBasketUrl();
    this.FillBasketProps();
    BX.ajax.loadJSON(this.basketUrl, this.basketParams, BX.delegate(this.BasketResult, this));
  };

  window.JCCatalogSection.prototype.Basket = function() {
    var contentBasketProps = '';
    if (!this.canBuy) {
      return;
    }
    switch (this.productType) {
      case 1://product
      case 2://set
        if (this.basketData.useProps && !this.basketData.emptyProps) {
          this.InitPopupWindow();
          this.obPopupWin.setTitleBar({
            content : BX.create('div', {
              style : {
                marginRight : '30px',
                whiteSpace  : 'nowrap'
              },
              text  : BX.message('TITLE_BASKET_PROPS')
            })
          });
          if (BX(this.visual.BASKET_PROP_DIV)) {
            contentBasketProps = BX(this.visual.BASKET_PROP_DIV).innerHTML;
          }
          this.obPopupWin.setContent(contentBasketProps);
          this.obPopupWin.setButtons([
            new BasketButton({
              ownerClass : this.obProduct.parentNode.parentNode.className,
              text       : BX.message('BTN_MESSAGE_SEND_PROPS'),
              events     : {
                click : BX.delegate(this.SendToBasket, this)
              }
            })
          ]);
          this.obPopupWin.show();
        } else {
          this.SendToBasket();
        }
        break;
      case 3://sku
        this.SendToBasket();
        break;
    }
  };

  window.JCCatalogSection.prototype.BasketResult = function(arResult) {
    var strContent = '', strPict = '', successful, buttons = [];

    if (!!this.obPopupWin) {
      this.obPopupWin.close();
    }
    if ('object' !== typeof arResult) {
      return false;
    }
    successful = (arResult.STATUS === 'OK');
    if (successful && this.basketAction === 'BUY') {
      this.BasketRedirect();
    } else {
      this.InitPopupWindow();
      if (successful) {
        BX.onCustomEvent('OnBasketChange');
        switch (this.productType) {
          case 1://
          case 2://
            strPict = this.product.pict.SRC;
            break;
          case 3:
            strPict = (!!this.offers[this.offerNum].PREVIEW_PICTURE ? this.offers[this.offerNum].PREVIEW_PICTURE.SRC : this.defaultPict.pict.SRC);
            break;
        }
        strContent = '<div style="width: 96%; margin: 10px 2%; text-align: center;"><img src="' + strPict + '" height="130" style="max-height:130px"><p>' + this.product.name + '</p></div>';
        if (this.showClosePopup) {
          buttons = [
            new BasketButton({
              ownerClass : 'goods-list',
              text       : BX.message("BTN_MESSAGE_BASKET_REDIRECT"),
              events     : {
                click : BX.delegate(this.BasketRedirect, this)
              },
              style      : {marginRight : '10px'}
            }), new BasketButton({
              //						ownerClass: this.obProduct.parentNode.parentNode.className,
              ownerClass : 'goods-list',
              text       : BX.message("BTN_MESSAGE_CLOSE_POPUP"),
              events     : {
                click : BX.delegate(this.obPopupWin.close, this.obPopupWin)
              }
            })
          ];
        } else {
          buttons = [
            new BasketButton({
              ownerClass : 'goods-list',
              text       : BX.message("BTN_MESSAGE_BASKET_REDIRECT"),
              events     : {
                click : BX.delegate(this.BasketRedirect, this)
              }
            })
          ];
        }
      } else {
        strContent = '<div style="width: 96%; margin: 10px 2%; text-align: center;"><p>' + (!!arResult.MESSAGE ? arResult.MESSAGE : BX.message('BASKET_UNKNOWN_ERROR')) + '</p></div>';
        buttons = [
          new BasketButton({
            ownerClass : this.obProduct.parentNode.parentNode.className,
            text       : BX.message('BTN_MESSAGE_CLOSE'),
            events     : {
              click : BX.delegate(this.obPopupWin.close, this.obPopupWin)
            }
          })
        ];
      }
      this.obPopupWin.setTitleBar({
        content : BX.create('div', {
          style : {
            marginRight : '30px',
            whiteSpace  : 'nowrap'
          },
          text  : (successful ? BX.message('TITLE_SUCCESSFUL') : BX.message('TITLE_ERROR'))
        })
      });
      this.obPopupWin.setContent(strContent);
      this.obPopupWin.setButtons(buttons);
      this.obPopupWin.show();
    }
  };

  window.JCCatalogSection.prototype.BasketRedirect = function() {
    location.href = (!!this.basketData.basketUrl ? this.basketData.basketUrl : BX.message('BASKET_URL'));
  };

  window.JCCatalogSection.prototype.InitPopupWindow = function() {
    if (!!this.obPopupWin) {
      return;
    }
    this.obPopupWin = BX.PopupWindowManager.create('CatalogSectionBasket_' + this.visual.ID, null, {
      autoHide   : false,
      offsetLeft : 0,
      offsetTop  : 0,
      overlay    : true,
      closeByEsc : true,
      titleBar   : true,
      closeIcon  : {
        top   : '10px',
        right : '10px'
      }
    });
  };
})(window);
/* End */
;; /* /local/templates/fan_2020/components/bitrix/catalog.section/calc_whole/script.js?165039018450305*/
; /* /local/templates/fan_2020/components/bitrix/catalog.section/calc_custom/script.js?155247456050981*/
